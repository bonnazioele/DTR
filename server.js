const express = require('express');
const path = require('path');
const { Pool } = require('pg');
const dotenv = require('dotenv');

dotenv.config();

const app = express();
const PORT = Number(process.env.PORT || 3000);

const pool = new Pool({
  host: process.env.DB_HOST || 'localhost',
  port: Number(process.env.DB_PORT || 5432),
  database: process.env.DB_NAME || 'dtr_system',
  user: process.env.DB_USER || 'postgres',
  password: process.env.DB_PASSWORD || ''
});

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Serve frontend files from current folder
app.use(express.static(__dirname));

function sendError(res, message, status = 500) {
  return res.status(status).json({
    success: false,
    message
  });
}

function parseDateToYmd(dateInput) {
  if (!dateInput || typeof dateInput !== 'string') return null;

  const isoMatch = /^\d{4}-\d{2}-\d{2}$/.test(dateInput);
  if (isoMatch) return dateInput;

  const parsed = new Date(dateInput);
  if (Number.isNaN(parsed.getTime())) return null;

  const year = parsed.getFullYear();
  const month = String(parsed.getMonth() + 1).padStart(2, '0');
  const day = String(parsed.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function parseTimeTo24Hour(timeInput) {
  if (timeInput === null || timeInput === undefined || timeInput === '') return null;
  if (typeof timeInput !== 'string') return null;

  const trimmed = timeInput.trim();

  if (/^\d{2}:\d{2}$/.test(trimmed)) {
    return `${trimmed}:00`;
  }

  if (/^\d{2}:\d{2}:\d{2}$/.test(trimmed)) {
    return trimmed;
  }

  const match = trimmed.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)$/i);
  if (match) {
    let hour = Number(match[1]);
    const minute = match[2];
    const second = match[3] || '00';
    const meridiem = match[4].toUpperCase();

    if (meridiem === 'AM') {
      if (hour === 12) hour = 0;
    } else {
      if (hour !== 12) hour += 12;
    }

    return `${String(hour).padStart(2, '0')}:${minute}:${second}`;
  }

  const parsed = new Date(`2000-01-01T${trimmed}`);
  if (!Number.isNaN(parsed.getTime())) {
    const h = String(parsed.getHours()).padStart(2, '0');
    const m = String(parsed.getMinutes()).padStart(2, '0');
    const s = String(parsed.getSeconds()).padStart(2, '0');
    return `${h}:${m}:${s}`;
  }

  return null;
}

function formatTimeForFrontend(value) {
  if (!value) return '';

  let hh;
  let mm;
  let ss;

  if (typeof value === 'string') {
    const parts = value.split(':');
    hh = Number(parts[0]);
    mm = Number(parts[1] || '0');
    ss = Number(parts[2] || '0');
  } else if (value instanceof Date) {
    hh = value.getHours();
    mm = value.getMinutes();
    ss = value.getSeconds();
  } else {
    return '';
  }

  const suffix = hh >= 12 ? 'PM' : 'AM';
  const hour12 = hh % 12 || 12;
  return `${hour12}:${String(mm).padStart(2, '0')}:${String(ss).padStart(2, '0')} ${suffix}`;
}

function formatDateKeyForFrontend(dateValue) {
  const date = new Date(dateValue);
  if (Number.isNaN(date.getTime())) return '';

  const weekday = date.toLocaleDateString('en-US', { weekday: 'short' });
  const month = date.toLocaleDateString('en-US', { month: 'short' });
  const day = date.getDate();
  const year = date.getFullYear();

  return `${weekday} ${month} ${day} ${year}`;
}

// Health check
app.get('/health', async (_req, res) => {
  try {
    await pool.query('SELECT 1');
    res.json({ success: true, message: 'Server and database are working.' });
  } catch (error) {
    res.status(500).json({ success: false, message: 'Database connection failed.' });
  }
});

// AUTH ROUTE
app.post('/auth.php', async (req, res) => {
  const { action } = req.body || {};

  try {
    switch (action) {
      case 'register': {
        const username = (req.body.username || '').trim();
        const password = req.body.password || '';

        if (!username || !password) {
          return sendError(res, 'Username and password are required.', 400);
        }

        if (password.length < 4) {
          return sendError(res, 'Password must be at least 4 characters.', 400);
        }

        const existing = await pool.query(
          'SELECT id FROM users WHERE username = $1 LIMIT 1',
          [username]
        );

        if (existing.rows.length > 0) {
          return res.json({
            success: false,
            message: 'Username already exists.'
          });
        }

        await pool.query(
          'INSERT INTO users (username, password) VALUES ($1, $2)',
          [username, password]
        );

        return res.json({
          success: true,
          message: 'Registration successful.'
        });
      }

      case 'login': {
        const username = (req.body.username || '').trim();
        const password = req.body.password || '';

        if (!username || !password) {
          return sendError(res, 'Username and password are required.', 400);
        }

        const result = await pool.query(
          'SELECT id, username, password FROM users WHERE username = $1 LIMIT 1',
          [username]
        );

        if (result.rows.length === 0) {
          return res.json({
            success: false,
            message: 'Invalid username or password.'
          });
        }

        const user = result.rows[0];

        if (user.password !== password) {
          return res.json({
            success: false,
            message: 'Invalid username or password.'
          });
        }

        return res.json({
          success: true,
          message: 'Login successful.',
          username: user.username
        });
      }

      case 'getUsers': {
        const result = await pool.query(
          'SELECT username FROM users ORDER BY username ASC'
        );

        return res.json({
          success: true,
          users: result.rows.map(row => row.username)
        });
      }

      default:
        return sendError(res, 'Unknown action.', 400);
    }
  } catch (error) {
    console.error('auth.php error:', error);
    return sendError(res, 'Server error while processing auth request.');
  }
});

// RECORDS ROUTE
app.post('/records.php', async (req, res) => {
  const { action } = req.body || {};

  try {
    switch (action) {
      case 'getRecords': {
        const username = (req.body.username || '').trim();

        if (!username) {
          return res.json({
            success: false,
            message: 'Username is required.',
            records: {}
          });
        }

        const result = await pool.query(
          `
          SELECT record_date, time_in, time_out, hours_worked
          FROM records
          WHERE username = $1
          ORDER BY record_date DESC
          `,
          [username]
        );

        const records = {};

        for (const row of result.rows) {
          const key = formatDateKeyForFrontend(row.record_date);

          records[key] = {
            timeIn: row.time_in ? formatTimeForFrontend(row.time_in) : '',
            timeOut: row.time_out ? formatTimeForFrontend(row.time_out) : '',
            hoursWorked:
              row.hours_worked !== null && row.hours_worked !== undefined
                ? String(row.hours_worked)
                : ''
          };
        }

        return res.json({
          success: true,
          records
        });
      }

      case 'saveRecord': {
        const username = (req.body.username || '').trim();
        const dateInput = (req.body.date || '').trim();
        const timeInInput = req.body.timeIn || null;
        const timeOutInput = req.body.timeOut || null;
        const hoursWorked =
          req.body.hoursWorked !== undefined &&
          req.body.hoursWorked !== null &&
          req.body.hoursWorked !== ''
            ? Number(req.body.hoursWorked)
            : null;

        if (!username || !dateInput) {
          return sendError(res, 'Username and date are required.', 400);
        }

        const recordDate = parseDateToYmd(dateInput);
        if (!recordDate) {
          return sendError(res, 'Invalid date format.', 400);
        }

        const timeIn = parseTimeTo24Hour(timeInInput);
        const timeOut = parseTimeTo24Hour(timeOutInput);

        await pool.query(
          `
          INSERT INTO records (username, record_date, time_in, time_out, hours_worked)
          VALUES ($1, $2, $3, $4, $5)
          ON CONFLICT (username, record_date)
          DO UPDATE SET
            time_in = EXCLUDED.time_in,
            time_out = EXCLUDED.time_out,
            hours_worked = EXCLUDED.hours_worked,
            updated_at = CURRENT_TIMESTAMP
          `,
          [username, recordDate, timeIn, timeOut, hoursWorked]
        );

        return res.json({
          success: true,
          message: 'Record saved successfully.'
        });
      }

      case 'deleteRecord': {
        const username = (req.body.username || '').trim();
        const dateInput = (req.body.date || '').trim();

        if (!username || !dateInput) {
          return sendError(res, 'Username and date are required.', 400);
        }

        const recordDate = parseDateToYmd(dateInput);
        if (!recordDate) {
          return sendError(res, 'Invalid date format.', 400);
        }

        await pool.query(
          'DELETE FROM records WHERE username = $1 AND record_date = $2',
          [username, recordDate]
        );

        return res.json({
          success: true,
          message: 'Record deleted successfully.'
        });
      }

      case 'getTargetHours': {
        const username = (req.body.username || '').trim();

        if (!username) {
          return sendError(res, 'Username is required.', 400);
        }

        const result = await pool.query(
          'SELECT target_hours FROM target_hours WHERE username = $1 LIMIT 1',
          [username]
        );

        if (result.rows.length === 0) {
          return res.json({
            success: true,
            targetHours: 480
          });
        }

        return res.json({
          success: true,
          targetHours: Number(result.rows[0].target_hours)
        });
      }

      case 'saveTargetHours': {
        const username = (req.body.username || '').trim();
        const targetHours = Number(req.body.targetHours);

        if (!username || Number.isNaN(targetHours) || targetHours < 0) {
          return sendError(res, 'Username and valid target hours are required.', 400);
        }

        await pool.query(
          `
          INSERT INTO target_hours (username, target_hours)
          VALUES ($1, $2)
          ON CONFLICT (username)
          DO UPDATE SET
            target_hours = EXCLUDED.target_hours,
            updated_at = CURRENT_TIMESTAMP
          `,
          [username, targetHours]
        );

        return res.json({
          success: true,
          message: 'Target hours saved successfully.'
        });
      }

      default:
        return sendError(res, 'Unknown action.', 400);
    }
  } catch (error) {
    console.error('records.php error:', error);
    return sendError(res, 'Server error while processing records request.');
  }
});

// Support direct browser test
app.get('/auth.php', (_req, res) => {
  res.json({
    success: false,
    message: 'Invalid request.'
  });
});

app.get('/records.php', (_req, res) => {
  res.json({
    success: false,
    message: 'Invalid request.'
  });
});

// SPA fallback
app.get('*', (req, res) => {
  res.sendFile(path.join(__dirname, 'index.html'));
});

app.listen(PORT, async () => {
  try {
    await pool.query('SELECT 1');
    console.log(`Server running at http://localhost:${PORT}`);
    console.log('PostgreSQL connection: OK');
  } catch (error) {
    console.error('Server started, but database connection failed:', error.message);
  }
});