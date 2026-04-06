const API_URL = '/';

// Authentication and User Management Functions
document.addEventListener('DOMContentLoaded', () => {
    updateClock();
    setInterval(updateClock, 1000);

    const currentUser = localStorage.getItem('currentUser');
    if (currentUser) {
        showDTRSection(currentUser);
    } else {
        showLoginSection();
    }
});

async function fetchJson(endpoint, payload) {
    const response = await fetch(API_URL + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const rawText = await response.text();

    try {
        return JSON.parse(rawText);
    } catch (error) {
        console.error(`Invalid JSON from ${endpoint}:`, rawText);
        throw new Error(`Server returned invalid JSON for ${endpoint}.`);
    }
}

function showLoginSection() {
    document.getElementById('loginSection').style.display = 'block';
    document.getElementById('dtrSection').style.display = 'none';
}

function showDTRSection(username) {
    document.getElementById('loginSection').style.display = 'none';
    document.getElementById('dtrSection').style.display = 'block';
    document.getElementById('welcomeUser').textContent = `Welcome, ${username}!`;

    loadRecords();
    loadTargetHours();
    updateUserSwitcher();

    const entryDateEl = document.getElementById('entryDate');
    if (entryDateEl) {
        entryDateEl.valueAsDate = new Date();
    }
}

function showLogin() {
    document.getElementById('loginForm').style.display = 'block';
    document.getElementById('registerForm').style.display = 'none';
}

function showRegister() {
    document.getElementById('loginForm').style.display = 'none';
    document.getElementById('registerForm').style.display = 'block';
}

async function register() {
    const username = document.getElementById('registerUsername').value.trim();
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('registerConfirm').value;

    if (!username || !password) {
        alert('Please enter username and password.');
        return;
    }

    if (password !== confirmPassword) {
        alert('Passwords do not match.');
        return;
    }

    if (password.length < 4) {
        alert('Password must be at least 4 characters.');
        return;
    }

    try {
        const data = await fetchJson('auth.php', {
            action: 'register',
            username,
            password
        });

        if (data.success) {
            alert('Registration successful! Please login.');
            document.getElementById('registerUsername').value = '';
            document.getElementById('registerPassword').value = '';
            document.getElementById('registerConfirm').value = '';
            showLogin();
        } else {
            alert(data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert(error.message || 'Failed to connect to server.');
    }
}

async function login() {
    const username = document.getElementById('loginUsername').value.trim();
    const password = document.getElementById('loginPassword').value;

    if (!username || !password) {
        alert('Please enter username and password.');
        return;
    }

    try {
        const data = await fetchJson('auth.php', {
            action: 'login',
            username,
            password
        });

        if (data.success) {
            localStorage.setItem('currentUser', username);
            document.getElementById('loginUsername').value = '';
            document.getElementById('loginPassword').value = '';
            showDTRSection(username);
        } else {
            alert(data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert(error.message || 'Failed to connect to server.');
    }
}

function logout() {
    localStorage.removeItem('currentUser');
    showLoginSection();
}

function switchUser() {
    const username = document.getElementById('userSwitcher').value;
    if (username) {
        localStorage.setItem('currentUser', username);
        showDTRSection(username);
    }
}

async function updateUserSwitcher() {
    const currentUser = localStorage.getItem('currentUser');
    const switcher = document.getElementById('userSwitcher');

    if (!switcher) return;

    while (switcher.options.length > 1) {
        switcher.remove(1);
    }

    try {
        const data = await fetchJson('auth.php', { action: 'getUsers' });

        if (data.success) {
            data.users.forEach(user => {
                if (user !== currentUser) {
                    const option = document.createElement('option');
                    option.value = user;
                    option.textContent = user;
                    switcher.appendChild(option);
                }
            });
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

function getCurrentUser() {
    return localStorage.getItem('currentUser');
}

function updateClock() {
    const now = new Date();
    const clock = document.getElementById('clock');
    if (clock) {
        clock.textContent = now.toLocaleTimeString();
    }
}

async function loadTargetHours() {
    const username = getCurrentUser();

    try {
        const data = await fetchJson('records.php', {
            action: 'getTargetHours',
            username
        });

        if (data.success) {
            document.getElementById('targetHours').value = data.targetHours;
            document.getElementById('targetDisplay').textContent = parseFloat(data.targetHours).toFixed(2);
            updateHoursSummary();
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

async function updateTargetHours() {
    const targetHours = document.getElementById('targetHours').value;
    const username = getCurrentUser();

    if (targetHours > 0) {
        try {
            const data = await fetchJson('records.php', {
                action: 'saveTargetHours',
                username,
                targetHours
            });

            if (data.success) {
                document.getElementById('targetDisplay').textContent = parseFloat(targetHours).toFixed(2);
                updateHoursSummary();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save target hours.');
        }
    } else {
        alert('Please enter a valid target hours value.');
    }
}

async function calculateTotalCompletedHours() {
    const username = getCurrentUser();

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        if (data.success) {
            let totalHours = 0;
            for (const date in data.records) {
                const record = data.records[date];
                if (record.hoursWorked) {
                    totalHours += parseFloat(record.hoursWorked);
                }
            }
            return totalHours;
        }
    } catch (error) {
        console.error('Error:', error);
    }

    return 0;
}

async function updateHoursSummary() {
    const totalCompleted = await calculateTotalCompletedHours();
    const username = getCurrentUser();

    try {
        const data = await fetchJson('records.php', {
            action: 'getTargetHours',
            username
        });

        const targetHours = parseFloat(data.targetHours || 480);
        const remaining = targetHours - totalCompleted;

        document.getElementById('totalCompleted').textContent = totalCompleted.toFixed(2);
        document.getElementById('remainingHours').textContent = remaining.toFixed(2);

        updateEstimatedCompletion(remaining);

        const remainingElement = document.getElementById('remainingHours');
        if (remaining <= 0) {
            remainingElement.style.color = '#28a745';
        } else if (remaining <= 50) {
            remainingElement.style.color = '#ffc107';
        } else {
            remainingElement.style.color = '#dc3545';
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

async function calculateAverageWeekdayHours() {
    const username = getCurrentUser();

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        if (data.success) {
            const weekdayHours = [];

            for (const date in data.records) {
                const record = data.records[date];
                const dateObj = new Date(date);
                const dayOfWeek = dateObj.getDay();

                if (dayOfWeek >= 1 && dayOfWeek <= 5 && record.hoursWorked) {
                    weekdayHours.push(parseFloat(record.hoursWorked));
                }
            }

            if (weekdayHours.length === 0) return 0;

            const sum = weekdayHours.reduce((acc, hours) => acc + hours, 0);
            return sum / weekdayHours.length;
        }
    } catch (error) {
        console.error('Error:', error);
    }

    return 0;
}

async function updateEstimatedCompletion(remaining) {
    const completionElement = document.getElementById('estimatedCompletion');

    if (remaining <= 0) {
        completionElement.textContent = 'Completed!';
        completionElement.style.color = '#28a745';
        return;
    }

    const avgWeekdayHours = await calculateAverageWeekdayHours();

    if (avgWeekdayHours <= 0) {
        completionElement.textContent = '--';
        completionElement.style.color = '#212529';
        return;
    }

    const daysNeeded = Math.ceil(remaining / avgWeekdayHours);

    let currentDate = new Date();
    let weekdaysCounted = 0;

    const todayDayOfWeek = currentDate.getDay();
    if (todayDayOfWeek === 0 || todayDayOfWeek === 6) {
        const daysUntilMonday = todayDayOfWeek === 0 ? 1 : 2;
        currentDate.setDate(currentDate.getDate() + daysUntilMonday);
    }

    while (weekdaysCounted < daysNeeded) {
        if (currentDate.getDay() >= 1 && currentDate.getDay() <= 5) {
            weekdaysCounted++;
            if (weekdaysCounted >= daysNeeded) break;
        }
        currentDate.setDate(currentDate.getDate() + 1);
    }

    const options = { weekday: 'short', month: 'short', day: 'numeric' };
    completionElement.textContent = currentDate.toLocaleDateString('en-US', options);
    completionElement.style.color = '#007bff';
}

async function recordTime() {
    const now = new Date();
    const today = now.toDateString();
    const time = now.toLocaleTimeString();
    const username = getCurrentUser();
    const actionButton = document.getElementById('actionButton');

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        const records = data.records || {};
        const todayRecord = records[today] || {};

        if (!todayRecord.timeIn) {
            todayRecord.timeIn = time;
            actionButton.textContent = 'Time Out';
            records[today] = todayRecord;
        } else if (!todayRecord.timeOut) {
            todayRecord.timeOut = time;
            actionButton.textContent = 'Time In';
            todayRecord.hoursWorked = calculateHours(todayRecord.timeIn, todayRecord.timeOut);
            records[today] = todayRecord;
        } else {
            alert('You have already recorded time in and time out for today.');
            return;
        }

        await fetchJson('records.php', {
            action: 'saveRecord',
            username,
            date: today,
            timeIn: todayRecord.timeIn,
            timeOut: todayRecord.timeOut,
            hoursWorked: todayRecord.hoursWorked || ''
        });

        loadRecords();
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to save record.');
    }
}

async function addManualEntry() {
    const entryDate = document.getElementById('entryDate').value;
    const entryTimeIn = document.getElementById('entryTimeIn').value;
    const entryTimeOut = document.getElementById('entryTimeOut').value;
    const username = getCurrentUser();

    if (!entryDate || !entryTimeIn || !entryTimeOut) {
        alert('Please fill in all fields: Date, Time In, and Time Out.');
        return;
    }

    const hoursWorked = calculateHours(entryTimeIn, entryTimeOut);

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        if (data.records && data.records[entryDate]) {
            if (!confirm('A record already exists for this date. Do you want to overwrite it?')) {
                return;
            }
        }

        await fetchJson('records.php', {
            action: 'saveRecord',
            username,
            date: entryDate,
            timeIn: entryTimeIn,
            timeOut: entryTimeOut,
            hoursWorked
        });

        document.getElementById('entryTimeIn').value = '';
        document.getElementById('entryTimeOut').value = '';

        alert('Entry added successfully!');
        loadRecords();
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to save record.');
    }
}

function calculateHours(timeIn, timeOut) {
    const inTime = new Date(`2000-01-01 ${timeIn}`);
    const outTime = new Date(`2000-01-01 ${timeOut}`);

    if (Number.isNaN(inTime.getTime()) || Number.isNaN(outTime.getTime())) {
        return '0.00';
    }

    if (outTime < inTime) {
        outTime.setDate(outTime.getDate() + 1);
    }

    const diffMs = outTime - inTime;
    const diffHours = (diffMs / (1000 * 60 * 60)) - 1;
    return diffHours.toFixed(2);
}

async function loadRecords() {
    const username = getCurrentUser();
    const dtrBody = document.getElementById('dtrBody');
    dtrBody.innerHTML = '';

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        const records = data.records || {};
        const sortedDates = Object.keys(records).sort((a, b) => new Date(b) - new Date(a));

        window.sortedDates = sortedDates;
        window.currentPage = 1;
        window.recordsPerPage = 10;

        displayPage(1, records);

        const today = new Date().toDateString();
        if (records[today] && !records[today].timeOut) {
            document.getElementById('actionButton').textContent = 'Time Out';
        } else {
            document.getElementById('actionButton').textContent = 'Time In';
        }

        updateHoursSummary();
    } catch (error) {
        console.error('Error:', error);
    }
}

function displayPage(page, records) {
    const dtrBody = document.getElementById('dtrBody');
    dtrBody.innerHTML = '';

    const sortedDates = window.sortedDates || [];
    const recordsPerPage = window.recordsPerPage || 10;
    const startIndex = (page - 1) * recordsPerPage;
    const endIndex = Math.min(startIndex + recordsPerPage, sortedDates.length);

    for (let i = startIndex; i < endIndex; i++) {
        const date = sortedDates[i];
        const record = records[date];
        const row = dtrBody.insertRow();

        row.insertCell(0).textContent = date;
        row.insertCell(1).textContent = record.timeIn;
        row.insertCell(2).textContent = record.timeOut || 'Pending';
        row.insertCell(3).textContent = record.hoursWorked || 'Pending';

        const actionCell = row.insertCell(4);
        const deleteBtn = document.createElement('button');
        deleteBtn.textContent = 'Delete';
        deleteBtn.className = 'delete-btn';
        deleteBtn.onclick = function () {
            deleteRecord(date);
        };
        actionCell.appendChild(deleteBtn);
    }

    updatePaginationControls();
}

function updatePaginationControls() {
    const sortedDates = window.sortedDates || [];
    const recordsPerPage = window.recordsPerPage || 10;
    const totalPages = Math.ceil(sortedDates.length / recordsPerPage);
    const currentPage = window.currentPage || 1;

    let paginationHTML = '';

    if (currentPage > 1) {
        paginationHTML += `<button onclick="goToPage(${currentPage - 1})">Prev</button>`;
    }

    for (let i = 1; i <= totalPages; i++) {
        if (i === currentPage) {
            paginationHTML += `<span class="page-number active">${i}</span>`;
        } else {
            paginationHTML += `<button onclick="goToPage(${i})">${i}</button>`;
        }
    }

    if (currentPage < totalPages) {
        paginationHTML += `<button onclick="goToPage(${currentPage + 1})">Next</button>`;
    }

    let paginationDiv = document.getElementById('paginationControls');
    if (!paginationDiv) {
        paginationDiv = document.createElement('div');
        paginationDiv.id = 'paginationControls';
        paginationDiv.className = 'pagination';
        const table = document.getElementById('dtrTable');
        table.parentNode.insertBefore(paginationDiv, table.nextSibling);
    }

    paginationDiv.innerHTML = paginationHTML;
}

async function goToPage(page) {
    window.currentPage = page;
    const username = getCurrentUser();

    try {
        const data = await fetchJson('records.php', {
            action: 'getRecords',
            username
        });

        displayPage(page, data.records || {});
    } catch (error) {
        console.error('Error:', error);
    }
}

async function deleteRecord(date) {
    const username = getCurrentUser();

    if (confirm(`Are you sure you want to delete the record for ${date}?`)) {
        try {
            await fetchJson('records.php', {
                action: 'deleteRecord',
                username,
                date
            });

            loadRecords();
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to delete record.');
        }
    }
}