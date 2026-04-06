<?php
session_start();
include 'config.php';

$roleId = isset($_SESSION['role_Id']) ? (int)$_SESSION['role_Id'] : 0;
$userId = isset($_SESSION['user_Id']) ? (int)$_SESSION['user_Id'] : 0;

// Only superadmin (role 1) may access
if ($roleId !== 1) die('Unauthorized access.');

// Only define $baseUrl as fallback if config.php didn't already set it
if (!isset($baseUrl)) $baseUrl = '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php include 'head.php'; ?>
  <title>Scorecard Reporting · Super Admin</title>
  <link rel="stylesheet" href="assets/css/superadmin_scorecard_reporting.css">
</head>

<body>
  <?php include 'header.php'; ?>
  <?php include 'sidebar.php'; ?>

  <main id="main" class="main">
    <div class="sa-reporting-wrap">

      <!-- Page header -->
      <div class="page-hd">
        <div>
          <div class="page-title">Scorecard Reporting</div>
          <div class="page-sub">Org-wide acknowledgment tracking, score distribution, and per-superior breakdown. Select a period to begin.</div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span class="period-chip" id="periodChip"></span>
          <!-- <button class="btn-export" id="btnExport" onclick="exportCSV()">↓ Export CSV</button> -->
          <div class="fb-status" id="fbStatus" style="font-size: 18px;">No records loaded</div>
        </div>
      </div>

      <!-- Filter bar -->
      <div class="filter-bar">
        <div class="fb-field">
          <div class="fb-label">Month</div>
          <select class="fb-sel" id="fMonth">
            <option value="january">January</option>
            <option value="february">February</option>
            <option value="march">March</option>
            <option value="april">April</option>
            <option value="may">May</option>
            <option value="june">June</option>
            <option value="july">July</option>
            <option value="august">August</option>
            <option value="september">September</option>
            <option value="october">October</option>
            <option value="november">November</option>
            <option value="december">December</option>
          </select>
        </div>
        <div class="fb-field">
          <div class="fb-label">Year</div>
          <select class="fb-sel" id="fYear" style="min-width:88px">
            <option value="2025"> 2025 </option>
            <option value="2026"> 2026 </option>
          </select>
        </div>
        <div class="fb-div"></div>
        <div class="fb-field">
          <div class="fb-label">Job Title</div>
          <select class="fb-sel" id="fTitle">
            <option value="all">All Titles</option>
          </select>
        </div>
        <div class="fb-field">
          <div class="fb-label">Immediate Superior</div>
          <select class="fb-sel" id="fSup">
            <option value="all">All Superiors</option>
          </select>
        </div>
        <button class="btn-load" id="btnLoad" onclick="loadRecords()">Load Records</button>
        <!-- <div class="fb-status" id="fbStatus" style="font-size: 18px;">No records loaded</div> -->
      </div>

      <!-- Analytics row -->
      <div class="analytics-row">
        <!-- Score filter indicator -->
        <div class="score-filter-indicator" id="scoreFilterIndicator" style="display:none;margin-bottom:12px;padding:8px 12px;background:var(--blue);color:#fff;border-radius:6px;font-size:13px;font-weight:500;">
          Showing: <span id="scoreFilterLabel">All Employees</span>
          <span style="float:right;cursor:pointer;font-weight:bold;" onclick="clearScoreFilter()">✕</span>
        </div>
        <div class="stat-group">
          <div class="stat-card sc-tot clickable" onclick="filterByScore('all')" title="Click to show all employees">
            <div class="stat-label">Total Employees</div>
            <div class="stat-val p" id="stTotal"><span style="color:var(--border);font-weight:800">—</span></div>
            <div class="stat-sub" id="stTotalSub">Select a period above</div>
          </div>
          <div class="stat-card sc-pass clickable" onclick="filterByScore('pass')" title="Click to show passing employees">
            <div class="stat-label">Passing Score ≥ 75%</div>
            <div class="stat-val g" id="stPass"><span style="color:var(--border);font-weight:800">—</span></div>
            <div class="stat-sub" id="stPassSub">—</div>
            <div class="stat-mini-bar">
              <div class="stat-mini-fill" id="stPassBar" style="width:0%;background:var(--pass)"></div>
            </div>
          </div>
          <div class="stat-card sc-fail clickable" onclick="filterByScore('fail')" title="Click to show failing employees">
            <div class="stat-label">Failing Score &lt; 75%</div>
            <div class="stat-val r" id="stFail"><span style="color:var(--border);font-weight:800">—</span></div>
            <div class="stat-sub" id="stFailSub">—</div>
            <div class="stat-mini-bar">
              <div class="stat-mini-fill" id="stFailBar" style="width:0%;background:var(--fail)"></div>
            </div>
          </div>
        </div>
        <div class="ack-card">
          <div class="ack-card-title">Acknowledgment Breakdown</div>
          <div id="ackBreakdown">
            <div style="padding:24px 0;text-align:center;color:var(--muted);font-size:12px;font-family:'Inter',sans-serif">Load records to view</div>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="table-section">
        <div class="bulk-bar" id="bulkBar">
          <div class="bulk-label">🗑 Delete<span id="bulkCount"></span> selected scorecards</div>
          <button class="btn-bulk-del" onclick="openDeleteModal()">Delete Selected</button>
          <button class="btn-bulk-cancel" onclick="clearSelection()">Cancel</button>
        </div>
        <div class="table-toolbar">
          <div style="display:flex;align-items:center;gap:10px">
            <div class="cb-wrap"><input type="checkbox" id="chkAll" onchange="toggleAll(this)" title="Select all" /></div>
            <div class="table-title">Employees <span id="tCount"></span></div>
          </div>
          <div class="tpills">
            <button class="tp on" data-ack="all" onclick="setAF(this,'all')">All</button>
            <button class="tp" data-ack="full" onclick="setAF(this,'full')">Fully Acknowledged</button>
            <button class="tp" data-ack="pending_superior" onclick="setAF(this,'pending_superior')">Pending Superior Acknowledgement</button>
            <button class="tp" data-ack="pending_employee" onclick="setAF(this,'pending_employee')">Pending Agent Acknowledgement</button>
            <button class="tp" data-ack="no_action" onclick="setAF(this,'no_action')">No Action Done</button>
          </div>
          <div class="toolbar-right">
            <select class="sort-sel" id="fSort" onchange="applyFilters()">
              <option value="name">Name A–Z</option>
              <option value="score_d">Score ↓</option>
              <option value="score_a">Score ↑</option>
              <option value="ack">Ack. Status</option>
            </select>
            <input class="tbl-search" type="text" id="fSearch" placeholder="Search name or ID…" oninput="applyFilters()" />
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th class="cb-th"></th>
              <th style="width:210px">Employee</th>
              <th>Job Title</th>
              <th>Immediate Superior</th>
              <th class="c">Score</th>
              <th class="c">Result</th>
              <th class="c">Acknowledgment</th>
              <th class="r">Actions</th>
            </tr>
          </thead>
          <tbody id="tbody"></tbody>
        </table>
        <div class="pagination-bar" id="paginationBar" style="display:none">
          <div class="pg-info" id="pgInfo"></div>
          <div class="pg-rows">
            <label class="pg-rows-label">Rows per page</label>
            <select class="pg-rows-sel" id="pgRowsSel" onchange="changePageSize(this.value)">
              <option value="10" selected>10</option>
              <option value="25">25</option>
              <option value="50">50</option>
              <option value="100">100</option>
            </select>
          </div>
          <div class="pg-btns" id="pgBtns"></div>
        </div>
      </div>

    </div>
    </div><!-- /.sa-reporting-wrap -->
  </main><!-- /#main -->

  <!-- ── DETAIL PANEL ── -->
  <div class="dp-bk" id="dpBk" onclick="closeDP()"></div>
  <div class="dp-panel" id="dpPanel">
    <div class="dp-head">
      <div>
        <div class="dp-ttl" id="dpTitle"></div>
        <div class="dp-sub-txt" id="dpSub"></div>
      </div>
      <button class="dp-cls" onclick="closeDP()">✕</button>
    </div>
    <div class="dp-body" id="dpBody">
      <div class="dp-loading"><span class="spinner"></span>Loading…</div>
    </div>
    <div class="dp-footer">
      <!-- <button class="dp-btn amber" id="dpRemindBtn" style="display:none">📨 Send Reminder</button> -->
      <button class="dp-btn purple" onclick="closeDP()">Close</button>
      <button class="dp-btn" style="background:var(--fail);color:#fff;margin-left:auto;" onclick="openDeleteFromPanel()" id="dpDelBtn">🗑 Delete Scorecard</button>
    </div>
  </div>

  <!-- ── DELETE MODAL ── -->
  <div class="modal-bk" id="modalBk" onclick="closeModal(event)">
    <div class="modal">
      <div class="modal-head">
        <div class="modal-icon">🗑</div>
        <div>
          <div class="modal-ttl" id="modalTitle">Delete Scorecard</div>
          <div class="modal-sub" id="modalSub">This action cannot be undone.</div>
        </div>
      </div>
      <div class="modal-body">
        <div class="modal-emp-list" id="modalEmpList"></div>
        <div class="modal-warn"><strong>Warning:</strong> Deleting a scorecard will remove it from the employee's record and reset their acknowledgment status. This action is permanent and cannot be reversed.</div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" onclick="closeModalBtn()">Cancel</button>
        <button class="btn-confirm-del" id="btnConfirmDel" onclick="confirmDelete()">Delete</button>
      </div>
    </div>
  </div>

  <!-- ── METRIC EDIT MODAL ── -->
  <div class="medit-bk" id="meditBk" onclick="if(event.target===this)closeMetricEdit()">
    <div class="medit-box">
      <div class="medit-head">
        <div>
          <div class="medit-title" id="meditTitle">Edit Metric</div>
          <div class="medit-sub" id="meditSub"></div>
        </div>
        <div class="medit-cls" onclick="closeMetricEdit()">&#x2715;</div>
      </div>
      <div class="medit-body">
        <div class="medit-info-row">
          <div class="medit-info-box">
            <div class="medit-info-lbl">Goal</div>
            <div class="medit-info-val" id="meditGoal">—</div>
          </div>
          <div class="medit-info-box">
            <div class="medit-info-lbl">Weight</div>
            <div class="medit-info-val" id="meditWeight">—</div>
          </div>
        </div>
        <div class="medit-fields">
          <div class="medit-field">
            <label class="medit-label">Actual Value <span class="req">*</span></label>
            <input class="medit-input" type="text" id="meditActual" placeholder="e.g. 4.00" oninput="meditPreview()" />
            <div class="medit-err" id="meditActualErr">Actual value is required.</div>
            <div class="medit-hint">The employee's recorded performance value.</div>
          </div>
          <div class="medit-field">
            <label class="medit-label">Equivalent Score <span class="req">*</span></label>
            <input class="medit-input" type="text" id="meditEquiv" placeholder="e.g. 35.00" oninput="meditPreview()" />
            <div class="medit-err" id="meditEquivErr">Equivalent score is required.</div>
            <div class="medit-hint">The weighted score contribution.</div>
          </div>
        </div>
        <div class="medit-equiv-preview">
          <span>&#9679; Preview — Actual: <strong id="meditPvActual">—</strong> &nbsp;·&nbsp; Equiv. Score: <strong id="meditPvEquiv">—</strong></span>
        </div>
      </div>
      <div class="medit-footer">
        <button class="medit-reset" onclick="resetMetricEdit()">&#x21BA; Reset to Original</button>
        <button class="btn-ghost" onclick="closeMetricEdit()">Cancel</button>
        <button class="medit-save" onclick="saveMetricEdit()">Save Changes</button>
      </div>
    </div>
  </div>

  <script>
    // ── PHP-injected session values ───────────────────────────────────────────────
    const TOKEN = '<?php echo isset($_SESSION["token"]) ? $_SESSION["token"] : ""; ?>';
    const BASE_URL = '<?php echo rtrim($baseUrl, "/") . "/"; ?>';
    // ── Helpers ───────────────────────────────────────────────────────────────────
    const AVC = ['#c8392b', '#d4890a', '#1a7a5e', '#3b5bdb', '#7c3aed', '#0891b2', '#be185d', '#0f766e'];


    function rowKey(r) {
      return `${r.eid}_${r.tleid}_${r.account}_${r.month}_${r.year}`;
    }

    function capFirst(s) {
      return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
    }

    function ini(name) {
      return (name || '').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?';
    }

    function avatarColor(name) {
      let h = 0;
      for (let c of (name || '')) h = (h * 31 + c.charCodeAt(0)) & 0xffffffff;
      return AVC[Math.abs(h) % AVC.length];
    }

    function sc(s) {
      return s >= 85 ? 'h' : s >= 75 ? 'm' : 'l';
    }

    function jtStyle(t) {
      const tl = (t || '').toLowerCase();
      if (tl.includes('manager')) return 'background:rgba(59,91,219,.1);color:#2563eb';
      if (tl.includes('superior')) return 'background:rgba(212,137,10,.1);color:var(--gold)';
      return 'background:rgba(26,122,94,.08);color:var(--pass)';
    }

    function toBool(v) {
      return v === true || v === 1 || v === '1' || v === 'true';
    }

    function hasAdminComment(r) {
      return toBool(r._hasAdminComment ?? r.hasAdminComment);
    }

    function ackKey(r) {
      const adminDone = toBool(r.hasAdminComment);
      const empDone = toBool(r.empAck);
      const supDone = toBool(r.supAck);

      // NEW FLOW: comment exists, so comment is part of the process
      if (adminDone) {
        if (empDone && supDone) return 'full';
        if (empDone && !supDone) return 'pending_superior';
        if (!empDone && !supDone) return 'pending_employee';

        // weird case: superior acknowledged without employee
        return 'pending_employee';
      }

      // OLD FLOW: no comment row, so use legacy behavior
      if (empDone && supDone) return 'full';
      if (empDone && !supDone) return 'pending_superior';
      if (!empDone && !supDone) return 'no_action';

      // weird case: superior acknowledged without employee
      if (!empDone && supDone) return 'pending_employee';

      return 'no_action';
    }

    function ackPillHTML(k) {
      if (k === 'full') {
        return '<span class="pill comp"><span class="pd"></span>Full Acknowledged</span>';
      }
      if (k === 'pending_superior') {
        return '<span class="pill part"><span class="pd"></span>Pending Superior Acknowledge</span>';
      }
      if (k === 'pending_employee') {
        return '<span class="pill pend"><span class="pd"></span>Pending Employee Acknowledge</span>';
      }
      return '<span class="pill none2"><span class="pd"></span>No Action Done</span>';
    }

    function resPillHTML(s) {
      return s >= 75 ?
        '<span class="pill pass"><span class="pd"></span>Pass</span>' :
        '<span class="pill fail"><span class="pd"></span>Fail</span>';
    }

    // ── API helpers ───────────────────────────────────────────────────────────────
    function apiFetch(ep) {
      return fetch(BASE_URL + ep, {
        method: 'GET',
        headers: {
          'Authorization': 'Bearer ' + TOKEN,
          'Content-Type': 'application/json'
        }
      }).then(r => r.json());
    }

    function apiPost(ep, body) {
      return fetch(BASE_URL + ep, {
        method: 'POST',
        headers: {
          'Authorization': 'Bearer ' + TOKEN,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(body)
      }).then(r => r.json());
    }

    function apiPut(ep, body) {
      return fetch(BASE_URL + ep, {
        method: 'PUT',
        headers: {
          'Authorization': 'Bearer ' + TOKEN,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(body)
      }).then(r => r.json());
    }

    function apiDelete(ep, body) {
      return fetch(BASE_URL + ep, {
        method: 'POST',
        headers: {
          'Authorization': 'Bearer ' + TOKEN,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(body)
      }).then(r => r.json());
    }

    // ── State ─────────────────────────────────────────────────────────────────────
    let loadedData = [],
      ackF = 'all',
      scoreF = 'all',  // Score filter: 'all', 'pass', or 'fail'
      selectedIds = new Set(),
      pendingDelete = [];
    let currentPanelRecord = null;
    let currentPage = 1;
    let PAGE_SIZE = 10;

    // ── Init: pre-populate filter dropdowns from scorecard_users2 ───────────────────────────
    let _allUsers = [];
    let _filtersBooted = false;
    let _titlesLoaded = false;
    let _yearsLoaded = false;

    (async function initFilters() {
      if (_filtersBooted) return;
      _filtersBooted = true;

      try {
        const tSel = document.getElementById('fTitle');
        const ySel = document.getElementById('fYear');

        // show temporary loading states
        tSel.innerHTML = '<option value="all">Loading titles...</option>';
        ySel.innerHTML = '<option value="">Loading years...</option>';

        // load users and years in parallel, but process them independently
        const usersPromise = apiFetch('scorecard_users2');
        const yearsPromise = apiFetch('admin_scorecard_years');
        // ── users / titles / superiors ─────────────────────────────
        usersPromise.then(usersResp => {
          if (!usersResp || !usersResp.success) {
            tSel.innerHTML = '<option value="all">All Titles</option>';
            rebuildSuperiorDropdown('all');
            return;
          }

          _allUsers = usersResp.users || [];

          tSel.innerHTML = '<option value="all">All Titles</option>';
          const titles = [...new Set(_allUsers.map(u => u.jobtitle_description).filter(Boolean))].sort();

          titles.forEach(t => {
            const o = document.createElement('option');
            o.value = t;
            o.textContent = t;
            tSel.appendChild(o);
          });

          rebuildSuperiorDropdown('all');

          if (!_titlesLoaded) {
            tSel.addEventListener('change', () => rebuildSuperiorDropdown(tSel.value));
            _titlesLoaded = true;
          }
        }).catch(err => {
          console.error('scorecard_users2 load error:', err);
          tSel.innerHTML = '<option value="all">All Titles</option>';
          rebuildSuperiorDropdown('all');
        });

        // ── years ──────────────────────────────────────────────────
        yearsPromise.then(yearsResp => {
          const years = (yearsResp.years || []).sort((a, b) => b - a);

          ySel.innerHTML = '';
          years.forEach(yr => {
            const o = document.createElement('option');
            o.value = String(yr);
            o.textContent = String(yr);
            ySel.appendChild(o);
          });

          // set default month/year only once
          const now = new Date();
          const prev = new Date(now.getFullYear(), now.getMonth() - 1, 1);
          const months = ['january', 'february', 'march', 'april', 'may', 'june',
            'july', 'august', 'september', 'october', 'november', 'december'
          ];

          document.getElementById('fMonth').value = months[prev.getMonth()];

          const prevYear = String(prev.getFullYear());
          ySel.value = years.map(String).includes(prevYear) ? prevYear : String(years[0] || '');
          _yearsLoaded = true;
        }).catch(err => {
          console.error('years load error:', err);
          ySel.innerHTML = '<option value="2025">2025</option><option value="2026">2026</option>';
        });

      } catch (e) {
        console.error('initFilters error:', e);
      }
    })();

    function rebuildSuperiorDropdown(selectedTitle) {
      const sSel = document.getElementById('fSup');
      const prevVal = sSel.value; // preserve selection if still valid

      // Which employees match the selected title?
      const matchingUsers = selectedTitle === 'all' ?
        _allUsers :
        _allUsers.filter(u => u.jobtitle_description === selectedTitle);

      // Collect the superior_ids of those employees
      const relevantSupIds = new Set(matchingUsers.map(u => String(u.superior_id)).filter(Boolean));

      // Get the superior user objects
      const sups = _allUsers
        .filter(u => relevantSupIds.has(String(u.user_id)))
        .sort((a, b) => `${a.firstname} ${a.lastname}`.localeCompare(`${b.firstname} ${b.lastname}`));

      // Rebuild dropdown
      sSel.innerHTML = '<option value="all">All Superiors</option>';
      sups.forEach(u => {
        const name = `${u.firstname||''} ${u.lastname||''}`.trim();
        const o = document.createElement('option');
        o.value = name;
        o.textContent = name;
        sSel.appendChild(o);
      });

      // Restore previous value if still in list, otherwise reset to "all"
      sSel.value = [...sSel.options].some(o => o.value === prevVal) ? prevVal : 'all';
    }

    // ── Load records ──────────────────────────────────────────────────────────────
    async function loadRecords() {
      const btn = document.getElementById('btnLoad');
      btn.disabled = true;
      btn.textContent = 'Loading…';

      const month = document.getElementById('fMonth').value;
      const year = document.getElementById('fYear').value;
      const title = document.getElementById('fTitle').value;
      const supId = document.getElementById('fSup').value;

      ackF = 'all';
      scoreF = 'all';
      document.querySelectorAll('.tp').forEach(b => b.classList.remove('on'));
      document.querySelector('.tp').classList.add('on');
      document.getElementById('fSearch').value = '';
      
      // Reset score filter indicator
      document.getElementById('scoreFilterIndicator').style.display = 'none';
      document.querySelectorAll('.stat-card').forEach(card => card.classList.remove('score-filtered'));
      document.getElementById('tbody').innerHTML = `<tr><td colspan="8" style="padding:24px;text-align:center;color:var(--muted);font-size:12px;font-family:'Inter',sans-serif"><span class="spinner"></span>Loading records…</td></tr>`;

      try {
        const params = new URLSearchParams({
          month,
          year,
          page_size: -1
        });
        if (title !== 'all') params.set('jobtitle', title.toLowerCase());
        // Note: fSup stores user_id of the superior; filter server-side if set
        // Since admin_scorecards_list uses superior_id for subordinate tree,
        // for exact superior match we filter client-side after load

        const resp = await apiFetch('admin_scorecards_list?' + params.toString());
        if (!resp.success) throw new Error(resp.message || 'Load failed');

        let data = resp.data || [];

        // Client-side superior filter by name (matches superior_name returned from API)
        if (supId !== 'all') {
          data = data.filter(r => (r.superior_name || '').trim() === supId.trim());
        }

        loadedData = data;
        selectedIds.clear();
        clearSelection();

        const mStr = capFirst(month);
        document.getElementById('periodChip').textContent = `${mStr} ${year}`;
        document.getElementById('periodChip').style.display = '';
        document.getElementById('fbStatus').textContent = ` ${loadedData.length} records ·${mStr} ${year}`;
        document.getElementById('fbStatus').className = 'fb-status loaded';

        updateAnalytics();
        applyFilters();
      } catch (e) {
        console.error(e);
        document.getElementById('fbStatus').textContent = 'Failed to load records';
        document.getElementById('fbStatus').className = 'fb-status';
        document.getElementById('tbody').innerHTML = `<tr><td colspan="8"><div class="state-box"><div class="state-icon">⚠️</div><div class="state-title">Load failed</div><div class="state-sub">${e.message}</div></div></td></tr>`;
      } finally {
        btn.disabled = false;
        btn.textContent = 'Load Records';
      }
    }

    async function hydrateAdminCommentFlags(rows) {
      await Promise.all(rows.map(async (r) => {


        try {
          const resp = await apiFetch(
            `scorecardcomment?eid=${r.eid}&year=${r.year}&month=${encodeURIComponent(r.month)}`
          );

          const commRows = Array.isArray(resp) ?
            resp :
            (resp && Array.isArray(resp.data) ? resp.data : []);

          // r._hasAdminComment = commRows.length > 0;
        } catch (e) {
          console.error('comment lookup failed for', r.eid, r.month, r.year, e);
          // r._hasAdminComment = false;
        }
      }));
    }

    // ── Analytics ─────────────────────────────────────────────────────────────────
    function updateAnalytics() {
      const d = loadedData,
        n = d.length;
      if (!n) {
        document.getElementById('ackBreakdown').innerHTML = '<div style="padding:24px 0;text-align:center;color:var(--muted);font-size:12px;font-family:\'Inter\',sans-serif">No records to display</div>';
        return;
      }

      const pass = d.filter(r => parseFloat(r.total_score || 0) >= 75).length;
      const fail = n - pass;
      document.getElementById('stTotal').textContent = n;
      document.getElementById('stTotalSub').textContent = 'Employees loaded this period';
      document.getElementById('stPass').textContent = pass;
      document.getElementById('stPassSub').textContent = `${Math.round(pass/n*100)}% pass rate`;
      document.getElementById('stPassBar').style.width = (pass / n * 100) + '%';
      document.getElementById('stFail').textContent = fail;
      document.getElementById('stFailSub').textContent = `${Math.round(fail/n*100)}% failure rate`;
      document.getElementById('stFailBar').style.width = (fail / n * 100) + '%';

      const full = d.filter(r => ackKey(r) === 'full').length;
      const pendingSuperior = d.filter(r => ackKey(r) === 'pending_superior').length;
      const pendingEmployee = d.filter(r => ackKey(r) === 'pending_employee').length;
      const noAction = d.filter(r => ackKey(r) === 'no_action').length;

      const pct = v => n ? Math.round(v / n * 100) : 0;
      const rows = [{
          key: 'full',
          label: 'Full Acknowledged',
          count: full,
          pct: pct(full),
          color: 'var(--pass)'
        },
        {
          key: 'pending_superior',
          label: 'Pending Superior Acknowledge',
          count: pendingSuperior,
          pct: pct(pendingSuperior),
          color: 'var(--blue)'
        },
        {
          key: 'pending_employee',
          label: 'Pending Employee Acknowledge',
          count: pendingEmployee,
          pct: pct(pendingEmployee),
          color: 'var(--pending)'
        },
        {
          key: 'no_action',
          label: 'No Action Done',
          count: noAction,
          pct: pct(noAction),
          color: 'var(--muted)'
        }
      ];
      document.getElementById('ackBreakdown').innerHTML = rows.map(r => `
  <div class="ack-row-item ack-clickable" onclick="goToAckFilter('${r.key}')"
       style="cursor:pointer"
       title="View ${r.label}">
    <div class="ack-row-label">${r.label}</div>
    <div class="ack-track">
      <div class="ack-fill" style="width:${r.pct}%;background:${r.color}"></div>
    </div>
    <div class="ack-num" style="color:${r.color}">${r.count}</div>
    <div class="ack-pct">${r.pct}%</div>
  </div>
`).join('');


    }

    function goToAckFilter(key) {
      // find the tpill button with the matching filter
      const btn = document.querySelector(`.tpills .tp[data-ack="${key}"]`);

      if (!btn) {
        console.warn("Ack filter button not found for:", key);
        return;
      }

      // activate the same logic used by the pills
      setAF(btn, key);

      // optional: scroll down to the employee table
      const table = document.querySelector('.table-section');
      if (table) {
        table.scrollIntoView({
          behavior: "smooth",
          block: "start"
        });
      }
    }

    // ── Ack filter pills ──────────────────────────────────────────────────────────
    function setAF(btn, val) {
      document.querySelectorAll('.tp').forEach(b => b.classList.remove('on'));
      btn.classList.add('on');
      ackF = val;
      applyFilters();
    }

    // ── Score filter (from stat cards) ────────────────────────────────────────────
    function filterByScore(filter) {
      scoreF = filter;
      
      // Update indicator
      const indicator = document.getElementById('scoreFilterIndicator');
      const label = document.getElementById('scoreFilterLabel');
      if (filter === 'all') {
        indicator.style.display = 'none';
      } else {
        indicator.style.display = 'block';
        label.textContent = filter === 'pass' ? 'Passing (≥75%)' : 'Failing (<75%)';
      }
      
      // Add visual indicator to stat cards
      document.querySelectorAll('.stat-card').forEach(card => card.classList.remove('score-filtered'));
      if (filter === 'pass') {
        document.querySelector('.sc-pass')?.classList.add('score-filtered');
      } else if (filter === 'fail') {
        document.querySelector('.sc-fail')?.classList.add('score-filtered');
      }
      
      applyFilters();
      
      // Scroll to table
      const table = document.querySelector('.table-section');
      if (table) {
        table.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }

    function clearScoreFilter() {
      filterByScore('all');
    }

    // ── Filter + sort ─────────────────────────────────────────────────────────────
    // ── Filtered data cache (for pagination) ─────────────────────────────────────
    let _filteredData = [];

    function applyFilters(resetPage) {
      if (resetPage !== false) currentPage = 1; // reset to page 1 on new filter
      const search = document.getElementById('fSearch').value.toLowerCase().trim();
      const sort = document.getElementById('fSort').value;
      let fil = loadedData.filter(r => {
        const k = ackKey(r);
        const score = parseFloat(r.total_score || 0);
        const isPassing = score >= 75;
        
        // Apply acknowledgment filter
        if (ackF !== 'all' && k !== ackF) return false;
        
        // Apply score filter
        if (scoreF === 'pass' && !isPassing) return false;
        if (scoreF === 'fail' && isPassing) return false;
        
        if (search && !r.employee_name.toLowerCase().includes(search) && !String(r.eid).includes(search)) return false;
        return true;
      });
      if (sort === 'name') fil.sort((a, b) => a.employee_name.localeCompare(b.employee_name));
      if (sort === 'score_d') fil.sort((a, b) => parseFloat(b.total_score || 0) - parseFloat(a.total_score || 0));
      if (sort === 'score_a') fil.sort((a, b) => parseFloat(a.total_score || 0) - parseFloat(b.total_score || 0));
      if (sort === 'ack') {
        const o = {
          full: 0,
          pending_superior: 1,
          pending_employee: 2,
          no_action: 3
        };
        fil.sort((a, b) => o[ackKey(a)] - o[ackKey(b)]);
      }
      _filteredData = fil;
      renderTable(fil);
    }

    // ── Table render (paginated) ──────────────────────────────────────────────────
    function renderTable(fil) {
      const mStr = capFirst(document.getElementById('fMonth').value);
      const y = document.getElementById('fYear').value;
      const total = fil.length;
      document.getElementById('tCount').textContent = `(${total})`;
      const tbody = document.getElementById('tbody');
      tbody.innerHTML = '';

      if (!loadedData.length) {
        tbody.innerHTML = `<tr><td colspan="8"><div class="state-box"><div class="state-icon">📊</div><div class="state-title">No records loaded</div><div class="state-sub">Select a period above and click <strong>Load Records</strong> to begin.</div></div></td></tr>`;
        document.getElementById('paginationBar').style.display = 'none';
        return;
      }
      if (!fil.length) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted);font-size:13px">No employees match the current filters.</td></tr>`;
        document.getElementById('paginationBar').style.display = 'none';
        return;
      }

      const totalPages = Math.ceil(total / PAGE_SIZE);
      if (currentPage > totalPages) currentPage = totalPages;
      const start = (currentPage - 1) * PAGE_SIZE;
      const page = fil.slice(start, start + PAGE_SIZE);

      page.forEach((r, i) => {
        const color = avatarColor(r.employee_name);
        const k = ackKey(r);
        const score = parseFloat(r.total_score || 0);
        const cls = sc(score);
        // ── FIX: key uses r.month (mk was undefined), and rowKey → key ──────────────
        const key = rowKey(r);
        const isChk = selectedIds.has(key);
        // const remBtn = (k === 'pend' || k === 'none') ?
        //   `<button class="btn-remind" onclick="event.stopPropagation();alert('Reminder sent to ${escAttr(r.employee_name)}')">📨 Remind</button>` : '';
        const tr = document.createElement('tr');
        tr.style.animationDelay = `${i*.04}s`;
        if (isChk) tr.style.background = 'rgba(200,57,43,.04)';
        tr.onclick = () => openDP(r, mStr, y);
        tr.innerHTML = `
      <td class="cb-td" onclick="event.stopPropagation()">
        <div class="cb-wrap"><input type="checkbox" data-key="${escAttr(key)}" ${isChk?'checked':''} onchange="toggleRow(this,this.dataset.key)"/></div>
      </td>
      <td><div class="emp-cell">
        <div class="emp-av" style="background:${color}">${ini(r.employee_name)}</div>
        <div><div class="emp-name">${escHtml(r.employee_name)}</div><div class="emp-id">ID: ${r.eid}</div></div>
      </div></td>
      <td><span class="jt-chip" style="${jtStyle(r.jobtitle)}">${escHtml(r.jobtitle)||'—'}</span></td>
      <td><span class="sup-txt">${escHtml(r.superior_name||'—')}</span></td>
      <td class="c">
        <div class="score-wrap">
          <div class="s-bar"><div class="s-fill ${cls}" style="width:${Math.min(score,100)}%"></div></div>
          <span class="s-num ${cls}">${score.toFixed(1)}%</span>
        </div>
      </td>
      <td class="c">${resPillHTML(score)}</td>
      <td class="c">${ackPillHTML(k)}</td>
      <td class="r" style="display:flex;gap:6px;align-items:center;justify-content:flex-end">
      <! -- remBtn -->
        <button class="btn-view" onclick="event.stopPropagation();openDP(loadedData.find(x=>x.eid===${r.eid}&&x.month==='${r.month}'&&String(x.year)==='${r.year}'),'${mStr}','${y}')">View</button>
        <button class="btn-del" data-rowkey="${escAttr(key)}" onclick="event.stopPropagation();openDeleteSingle(this.dataset.rowkey)">🗑</button>
      </td>`;
        tbody.appendChild(tr);
      });

      renderPagination(total, totalPages);
    }

    function renderPagination(total, totalPages) {
      const bar = document.getElementById('paginationBar');
      if (total === 0) {
        bar.style.display = 'none';
        return;
      }
      bar.style.display = 'flex';

      const start = (currentPage - 1) * PAGE_SIZE + 1;
      const end = Math.min(currentPage * PAGE_SIZE, total);
      document.getElementById('pgInfo').textContent = `Showing ${start}–${end} of ${total} employees`;

      const btns = document.getElementById('pgBtns');
      btns.innerHTML = '';

      const mkBtn = (label, page, active, disabled) => {
        const b = document.createElement('button');
        b.className = 'pg-btn' + (active ? ' active' : '');
        b.disabled = disabled;
        b.innerHTML = label;
        if (!disabled && !active) b.onclick = () => {
          currentPage = page;
          renderTable(_filteredData);
        };
        return b;
      };

      btns.appendChild(mkBtn('«', 1, false, currentPage === 1));
      btns.appendChild(mkBtn('‹', currentPage - 1, false, currentPage === 1));

      // page number buttons with ellipsis
      let pages = [];
      if (totalPages <= 7) {
        pages = Array.from({
          length: totalPages
        }, (_, i) => i + 1);
      } else {
        pages = [1];
        if (currentPage > 3) pages.push('…');
        for (let p = Math.max(2, currentPage - 1); p <= Math.min(totalPages - 1, currentPage + 1); p++) pages.push(p);
        if (currentPage < totalPages - 2) pages.push('…');
        pages.push(totalPages);
      }
      pages.forEach(p => {
        if (p === '…') {
          const s = document.createElement('span');
          s.className = 'pg-ellipsis';
          s.textContent = '…';
          btns.appendChild(s);
        } else {
          btns.appendChild(mkBtn(p, p, p === currentPage, false));
        }
      });

      btns.appendChild(mkBtn('›', currentPage + 1, false, currentPage === totalPages));
      btns.appendChild(mkBtn('»', totalPages, false, currentPage === totalPages));
    }

    function changePageSize(val) {
      PAGE_SIZE = parseInt(val, 10);
      currentPage = 1;
      renderTable(_filteredData);
    }

    function escHtml(s) {
      const d = document.createElement('div');
      d.textContent = s || '';
      return d.innerHTML;
    }

    function escAttr(s) {
      return (s || '').replace(/'/g, "\\'");
    }

    // ── Selection ─────────────────────────────────────────────────────────────────
    function toggleRow(cb, key) {
      if (cb.checked) selectedIds.add(key);
      else selectedIds.delete(key);
      cb.closest('tr').style.background = cb.checked ? 'rgba(200,57,43,.04)' : '';
      const allCbs = document.querySelectorAll('tbody input[type=checkbox]');
      const chkAll = document.getElementById('chkAll');
      const n = [...allCbs].filter(c => c.checked).length;
      chkAll.indeterminate = n > 0 && n < allCbs.length;
      chkAll.checked = n === allCbs.length && allCbs.length > 0;
      updateBulkBar();
    }

    function toggleAll(master) {
      document.querySelectorAll('tbody input[type=checkbox]').forEach(cb => {
        cb.checked = master.checked;
        const key = cb.dataset.key;
        if (master.checked) selectedIds.add(key);
        else selectedIds.delete(key);
        cb.closest('tr').style.background = master.checked ? 'rgba(200,57,43,.04)' : '';
      });
      updateBulkBar();
    }

    function clearSelection() {
      selectedIds.clear();
      document.querySelectorAll('tbody input[type=checkbox]').forEach(cb => {
        cb.checked = false;
        cb.closest('tr').style.background = '';
      });
      document.getElementById('chkAll').checked = false;
      document.getElementById('chkAll').indeterminate = false;
      updateBulkBar();
    }

    function updateBulkBar() {
      const bar = document.getElementById('bulkBar'),
        n = selectedIds.size;
      if (n > 0) {
        bar.classList.add('show');
        document.getElementById('bulkCount').textContent = ` ${n}`;
      } else bar.classList.remove('show');
    }

    // ── Delete ────────────────────────────────────────────────────────────────────
    function _showModal() {
      const modalBk = document.getElementById('modalBk');
      // Teleport modal to <body> so it escapes any CSS stacking context trap
      if (modalBk.parentElement !== document.body) {
        document.body.appendChild(modalBk);
      }
      modalBk.classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    function openDeleteSingle(key) {
      console.log('[DELETE] openDeleteSingle key:', key);
      const r = loadedData.find(x => rowKey(x) === key);
      if (!r) {
        console.warn('[DELETE] No record found. Available keys:', loadedData.map(x => rowKey(x)));
        alert('Record not found for deletion. Check the browser console.');
        return;
      }
      pendingDelete = [key];
      document.getElementById('modalTitle').textContent = 'Delete Scorecard';
      document.getElementById('modalSub').textContent = 'You are about to permanently delete 1 scorecard from ' + capFirst(r.month) + ' ' + r.year + '.';
      buildModalList([r]);
      document.getElementById('btnConfirmDel').textContent = 'Delete Scorecard';
      _showModal();
    }

    function openDeleteModal() {
      if (!selectedIds.size) return;
      pendingDelete = [...selectedIds];
      const records = pendingDelete.map(key => loadedData.find(x => rowKey(x) === key)).filter(Boolean);
      const mStr = capFirst(document.getElementById('fMonth').value),
        y = document.getElementById('fYear').value;
      document.getElementById('modalTitle').textContent = 'Delete ' + records.length + ' Scorecard' + (records.length>1?'s':'');
      document.getElementById('modalSub').textContent = 'You are about to permanently delete ' + records.length + ' scorecard' + (records.length>1?'s':'') + ' from ' + mStr + ' ' + y + '.';
      buildModalList(records);
      document.getElementById('btnConfirmDel').textContent = 'Delete ' + records.length + ' Scorecard' + (records.length>1?'s':'');
      _showModal();
    }

    function openDeleteFromPanel() {
      if (!currentPanelRecord) return;
      const key = rowKey(currentPanelRecord);
      setTimeout(() => openDeleteSingle(key), 350);
    }

    function buildModalList(records) {
      document.getElementById('modalEmpList').innerHTML = records.map(r => `
    <div class="modal-emp-row">
      <div class="modal-emp-av" style="background:${avatarColor(r.employee_name)}">${ini(r.employee_name)}</div>
      <div>
        <div class="modal-emp-name">${escHtml(r.employee_name)}</div>
        <div class="modal-emp-meta">ID ${r.eid} · ${escHtml(r.jobtitle||'—')} · ${capFirst(r.month)} ${r.year}</div>
      </div>
    </div>`).join('');
    }

    function closeModal(e) {
      if (e.target === document.getElementById('modalBk')) closeModalBtn();
    }

    function closeModalBtn() {
      document.getElementById('modalBk').classList.remove('open');
      document.body.style.overflow = '';
      pendingDelete = [];
    }

    async function confirmDelete() {
      if (!pendingDelete.length) return;

      const btn = document.getElementById('btnConfirmDel');
      btn.disabled = true;
      btn.textContent = 'Deleting…';

      try {
        // Build simple list of {eid, month, year} — no need to fetch scorecard_ids first
        const records = pendingDelete
          .map(key => loadedData.find(x => rowKey(x) === key))
          .filter(Boolean)
          .map(r => ({ eid: r.eid, month: r.month, year: r.year }));

        if (!records.length) {
          throw new Error('Could not match any selected rows to loaded data.');
        }

        const resp = await apiDelete('scorecards/delete-by-period', { records });
        if (!resp.success) throw new Error(resp.message || 'Delete failed');

        // Remove from local data
        loadedData = loadedData.filter(r => !pendingDelete.includes(rowKey(r)));
        pendingDelete.forEach(k => selectedIds.delete(k));

        clearSelection();
        updateBulkBar();
        updateAnalytics();
        applyFilters();

        closeModalBtn();
        document.body.style.overflow = '';
        currentPanelRecord = null;
        pendingDelete = [];

      } catch (e) {
        console.error('[DELETE] confirmDelete failed:', e);
        alert('Delete failed: ' + e.message);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Delete';
      }
    }

        // ── Detail panel ──────────────────────────────────────────────────────────────
    async function openDP(r, mStr, y) {
      if (!r) return;
      currentPanelRecord = r;
      document.getElementById('dpTitle').textContent = `${mStr} ${y} Scorecard`;
      document.getElementById('dpSub').textContent = `${r.employee_name} · ID ${r.eid} · ${r.jobtitle||'—'}`;
      document.getElementById('dpBody').innerHTML = `<div class="dp-loading"><span class="spinner"></span>Loading…</div>`;
      // document.getElementById('dpRemindBtn').style.display = (ackKey(r) === 'pend' || ackKey(r) === 'none') ? '' : 'none';
      document.getElementById('dpBk').classList.add('open');
      document.getElementById('dpPanel').classList.add('open');
      document.body.style.overflow = 'hidden';

      const color = avatarColor(r.employee_name);

      // Fetch metrics + commitment in parallel
      let metrics = r._metrics || null;
      let commitment = {};

      try {
        if (!r.tleid) {
          throw new Error('Missing team lead ID (tleid) for this record.');
        }

        let scResp = null;
        let commResp = null;

        try {
          scResp = metrics ?
            null :
            await apiFetch(`scorecards/${r.eid}/${r.tleid}/${r.month}/${r.year}`);
        } catch (e) {
          throw new Error(`Scorecard metrics fetch failed for eid=${r.eid}, tleid=${r.tleid}, month=${r.month}, year=${r.year}`);
        }

        try {
          commResp = await apiFetch(`scorecardcomment?eid=${r.eid}&year=${r.year}&month=${encodeURIComponent(r.month)}`);
        } catch (e) {
          console.warn('Comment fetch failed, continuing without comments:', e);
          commResp = {
            data: []
          };
        }

        if (scResp && scResp.success && Array.isArray(scResp.data)) {
          metrics = scResp.data;
          r._metrics = metrics;
        }

        const commRows = Array.isArray(commResp) ?
          commResp :
          (commResp && Array.isArray(commResp.data) ? commResp.data : []);

        if (commRows.length) {
          commitment = {
            success: commRows.map(c => c.areaofsuccess).filter(Boolean),
            opps: commRows.map(c => c.areaofoppurtunity).filter(Boolean),
            plans: commRows.map(c => c.smartactionplan).filter(Boolean),
          };
        }
      } catch (e) {
        console.error('detail fetch:', e);
        document.getElementById('dpBody').innerHTML = `
    <div class="state-box">
      <div class="state-icon">⚠️</div>
      <div class="state-title">Failed to load scorecard details</div>
      <div class="state-sub">${e.message}</div>
    </div>
  `;
        return;
      }

      // ── FIX: Recalculate total from fetched metrics instead of using r.total_score
      // from admin_scorecards_list. That API uses SUM(equivalentscore) with a LEFT JOIN
      // on scorecardacknowledge — if multiple ack rows exist for the same employee/month,
      // the JOIN fans out the scorecard rows and the SUM inflates. Summing the raw
      // metric rows directly always gives the correct value.
      const score = (metrics && metrics.length) ?
        metrics.reduce((sum, m) => sum + parseFloat(m.equivalentscore || 0), 0) :
        parseFloat(r.total_score || 0);

      // Also sync back so the table row updates if the user re-opens
      r.total_score = score;

      const cls = sc(score);

      // Build metrics rows
      let mr = metrics && metrics.length ? metrics.map((m, i) => {
        const edited = m._edited ? `<span class="edited-badge">Edited</span>` : '';
        return `<tr>
      <td><div class="dp-mn">${escHtml(m.metric)}${edited}</div><div class="dp-md">${escHtml(m.definition||'')}</div></td>
      <td>${escHtml(String(m.goal||'—'))}</td>
      <td>${escHtml(String(m.weight||'—'))}</td>
      <td class="${m._edited?'edited-mark':''}">${escHtml(String(m.actualscore||'—'))}</td>
      <td class="${m._edited?'edited-mark':''}">${escHtml(String(m.equivalentscore||'—'))}</td>
      <td style="text-align:center"><button class="btn-edit-metric" onclick="openMetricEdit(${i})">✎ Edit</button></td>
    </tr>`;
      }).join('') : `<tr><td colspan="6" style="color:var(--muted);font-style:italic;text-align:center">No metric data found.</td></tr>`;
      mr += `<tr class="dp-tot-tr"><td colspan="5"><strong>Total Score</strong></td><td class="dp-tscore ${cls}" style="text-align:center">${score.toFixed(2)}%</td></tr>`;

      // Build commitment rows
      const maxC = Math.max((commitment.success || []).length, (commitment.opps || []).length, (commitment.plans || []).length, 1);
      let cr = '';
      for (let i = 0; i < maxC; i++) {
        cr += `<tr>
      <td>${escHtml((commitment.success||[])[i]||'')||'<span style="color:var(--muted);font-style:italic">—</span>'}</td>
      <td>${escHtml((commitment.opps||[])[i]  ||'')  ||'<span style="color:var(--muted);font-style:italic">—</span>'}</td>
      <td>${escHtml((commitment.plans||[])[i]  ||'') ||'<span style="color:var(--muted);font-style:italic">—</span>'}</td>
    </tr>`;
      }

      // Ack timeline
      const adminDone = hasAdminComment(r) || !!(
        (commitment.success || []).length ||
        (commitment.opps || []).length ||
        (commitment.plans || []).length
      );
      r._hasAdminComment = !!adminDone;

      const empDone = toBool(r.empAck);
      const supDone = toBool(r.supAck);

      const tlHtml = `
        <div class="dp-tl">
          <div class="dp-nd">
            <div class="dp-circ done">✓</div>
            <div class="dp-nd-lbl">Released</div>
          </div>

          <div class="dp-conn done"></div>

          <div class="dp-nd">
            <div class="dp-circ ${adminDone ? 'done' : 'cur'}">${adminDone ? '✓' : '1'}</div>
            <div class="dp-nd-lbl">Superior Comment</div>
          </div>

          <div class="dp-conn ${adminDone ? 'done' : ''}"></div>

          <div class="dp-nd">
            <div class="dp-circ ${empDone ? 'done' : adminDone ? 'cur' : 'wait'}">${empDone ? '✓' : '2'}</div>
            <div class="dp-nd-lbl">Employee Acknowledge</div>
          </div>

          <div class="dp-conn ${empDone ? 'done' : ''}"></div>

          <div class="dp-nd">
            <div class="dp-circ ${supDone ? 'done' : empDone ? 'cur' : 'wait'}">${supDone ? '✓' : '3'}</div>
            <div class="dp-nd-lbl">Superior Acknowledge</div>
          </div>

          <div class="dp-conn ${supDone ? 'done' : ''}"></div>

          <div class="dp-nd">
            <div class="dp-circ ${supDone ? 'done' : 'wait'}">✓</div>
            <div class="dp-nd-lbl">Complete</div>
          </div>
        </div>`;

      document.getElementById('dpBody').innerHTML = `
    
    <div class="dp-hero">
      <div class="dp-av" style="background:${color}">${ini(r.employee_name)}</div>
      <div style="flex:1">
        <div class="dp-em-name">${escHtml(r.employee_name)}</div>
        <div class="dp-em-meta">
          <span><strong>Job Title:</strong> <span class="jt-chip" style="${jtStyle(r.jobtitle)};padding:2px 7px">${escHtml(r.jobtitle||'—')}</span></span>
          <span><strong>Superior:</strong> ${escHtml(r.superior_name||'—')}</span>
        </div>
      </div>
      <div class="dp-sc-badge">
        <div class="dp-sc-big ${cls}">${score.toFixed(1)}%</div>
        <div class="dp-sc-lbl">Total Score</div>
        <div style="margin-top:6px">${resPillHTML(score)}</div>
      </div>
    </div>

    <div class="dp-sec">Scorecard Information</div>
    <div class="dp-igrid">
      <div class="dp-if"><label>Employee ID</label><div class="val">${r.eid}</div></div>
      <div class="dp-if"><label>Period</label><div class="val">${mStr} ${y}</div></div>
      <div class="dp-if"><label>Job Title</label><div class="val">${escHtml(r.jobtitle||'—')}</div></div>
      <div class="dp-if"><label>Date Issued</label><div class="val">${r.uploaded||'—'}</div></div>
      <div class="dp-if"><label>Immediate Superior</label><div class="val">${escHtml(r.superior_name||'—')}</div></div>
      <div class="dp-if"><label>Import Batch</label><div class="val">${escHtml(r.source||'—')}</div></div>
    </div>

    <div class="dp-sec">Metric Breakdown</div>
    <table class="dp-mtbl">
      <thead><tr><th>Metric</th><th>Goal</th><th>Weight</th><th>Actual</th><th>Equiv. Score</th><th style="width:60px;text-align:center">Edit</th></tr></thead>
      <tbody id="dpMetrics">${mr}</tbody>
    </table>
    <div class="dp-note"><strong>Note:</strong> Data is tallied by the Reporting Team and verified by the Immediate Superior and the Employee. Those whose total scores fall below the median of the Quartile will be considered as "failed."</div>

    <div class="dp-sec">Acknowledgment Status</div>
    ${tlHtml}

    <div class="dp-sec">Commitment Form</div>
    <table class="dp-mtbl">
      <thead><tr><th>Areas of Success</th><th>Areas of Opportunities</th><th>SMART Action Plans</th></tr></thead>
      <tbody>${cr}</tbody>
    </table>`;
    }

    function closeDP() {
      document.getElementById('dpBk').classList.remove('open');
      document.getElementById('dpPanel').classList.remove('open');
      document.body.style.overflow = '';
    }
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        closeDP();
        closeModalBtn();
        closeMetricEdit();
      }
    });

    // ── Metric edit ───────────────────────────────────────────────────────────────
    let editingMetricIdx = null,
      meditOriginal = null;

    function openMetricEdit(idx) {
      if (!currentPanelRecord || !currentPanelRecord._metrics) return;
      const m = currentPanelRecord._metrics[idx];
      editingMetricIdx = idx;
      meditOriginal = {
        actual: m.actualscore,
        equiv: m.equivalentscore
      };
      document.getElementById('meditTitle').textContent = 'Edit Metric — ' + m.metric;
      document.getElementById('meditSub').textContent = m.definition || '';
      document.getElementById('meditGoal').textContent = m.goal || '—';
      document.getElementById('meditWeight').textContent = m.weight || '—';
      document.getElementById('meditActual').value = m.actualscore || '';
      document.getElementById('meditEquiv').value = m.equivalentscore || '';
      ['meditActual', 'meditEquiv'].forEach(id => document.getElementById(id).classList.remove('err'));
      ['meditActualErr', 'meditEquivErr'].forEach(id => document.getElementById(id).classList.remove('show'));
      meditPreview();
      document.getElementById('meditBk').classList.add('open');
      document.getElementById('meditActual').focus();
    }

    function meditPreview() {
      document.getElementById('meditPvActual').textContent = document.getElementById('meditActual').value.trim() || '—';
      document.getElementById('meditPvEquiv').textContent = document.getElementById('meditEquiv').value.trim() || '—';
    }

    function closeMetricEdit() {
      document.getElementById('meditBk').classList.remove('open');
      editingMetricIdx = null;
      meditOriginal = null;
    }

    function resetMetricEdit() {
      if (!meditOriginal) return;
      document.getElementById('meditActual').value = meditOriginal.actual || '';
      document.getElementById('meditEquiv').value = meditOriginal.equiv || '';
      if (currentPanelRecord && editingMetricIdx !== null) delete currentPanelRecord._metrics[editingMetricIdx]._edited;
      meditPreview();
    }

    async function saveMetricEdit() {
      const actual = document.getElementById('meditActual').value.trim();
      const equiv = document.getElementById('meditEquiv').value.trim();
      let valid = true;
      if (!actual) {
        document.getElementById('meditActual').classList.add('err');
        document.getElementById('meditActualErr').classList.add('show');
        valid = false;
      } else {
        document.getElementById('meditActual').classList.remove('err');
        document.getElementById('meditActualErr').classList.remove('show');
      }
      if (!equiv) {
        document.getElementById('meditEquiv').classList.add('err');
        document.getElementById('meditEquivErr').classList.add('show');
        valid = false;
      } else {
        document.getElementById('meditEquiv').classList.remove('err');
        document.getElementById('meditEquivErr').classList.remove('show');
      }
      if (!valid) return;

      const m = currentPanelRecord._metrics[editingMetricIdx];
      const isChanged = actual !== String(meditOriginal.actual) || equiv !== String(meditOriginal.equiv);

      if (isChanged) {
        try {
          const btn = document.querySelector('.medit-save');
          btn.disabled = true;
          btn.textContent = 'Saving…';
          await apiPut(`scorecard/${m.scorecard_id}`, {
            actualscore: actual,
            equivalentscore: equiv
          });
          btn.disabled = false;
          btn.textContent = 'Save Changes';
        } catch (e) {
          alert('Save failed: ' + e.message);
          document.querySelector('.medit-save').disabled = false;
          document.querySelector('.medit-save').textContent = 'Save Changes';
          return;
        }
      }

      // Update in-memory
      m.actualscore = actual;
      m.equivalentscore = equiv;
      m._edited = isChanged;

      // Recalculate total_score in loadedData row
      const newTotal = currentPanelRecord._metrics.reduce((s, x) => s + parseFloat(x.equivalentscore || 0), 0);
      currentPanelRecord.total_score = newTotal;
      const lr = loadedData.find(x => x.eid === currentPanelRecord.eid && x.month === currentPanelRecord.month && String(x.year) === String(currentPanelRecord.year));
      if (lr) {
        lr.total_score = newTotal;
        lr._metrics = currentPanelRecord._metrics;
      }

      // Re-render metric table in panel
      const score = newTotal,
        cls2 = sc(score);
      document.getElementById('dpMetrics').innerHTML = currentPanelRecord._metrics.map((mx, i) => {
        const ed = mx._edited ? `<span class="edited-badge">Edited</span>` : '';
        return `<tr>
      <td><div class="dp-mn">${escHtml(mx.metric)}${ed}</div><div class="dp-md">${escHtml(mx.definition||'')}</div></td>
      <td>${escHtml(String(mx.goal||'—'))}</td><td>${escHtml(String(mx.weight||'—'))}</td>
      <td class="${mx._edited?'edited-mark':''}">${escHtml(String(mx.actualscore||'—'))}</td>
      <td class="${mx._edited?'edited-mark':''}"><strong>${escHtml(String(mx.equivalentscore||'—'))}</strong></td>
      <td style="text-align:center"><button class="btn-edit-metric" onclick="openMetricEdit(${i})">✎ Edit</button></td>
    </tr>`;
      }).join('') + `<tr class="dp-tot-tr"><td colspan="5"><strong>Total Score</strong></td><td class="dp-tscore ${cls2}" style="text-align:center">${score.toFixed(2)}%</td></tr>`;

      closeMetricEdit();
    }

    // ── Export CSV ────────────────────────────────────────────────────────────────
    function exportCSV() {
      if (!loadedData.length) {
        alert('Load records first before exporting.');
        return;
      }
      const mStr = capFirst(document.getElementById('fMonth').value);
      const y = document.getElementById('fYear').value;
      const headers = ['Employee ID', 'Name', 'Job Title', 'Immediate Superior', 'Account', 'Total Score', 'Result', 'Emp Ack', 'Sup Ack', 'Ack Status', 'Uploaded', 'Batch'];
      const rows = loadedData.map(r => {
        const score = parseFloat(r.total_score || 0);
        return [r.eid, r.employee_name, r.jobtitle || '', r.superior_name || '', r.account || '', score.toFixed(2), score >= 75 ? 'Pass' : 'Fail', r.empAck ? 'Yes' : 'No', r.supAck ? 'Yes' : 'No', ackKey(r), r.uploaded || '', r.source || ''];
      });
      const csv = [headers, ...rows].map(row => row.map(v => `"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
      const a = document.createElement('a');
      a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
      a.download = `scorecard_report_${mStr}_${y}.csv`;
      a.click();
    }

    // Init table empty state
    renderTable([]);
  </script>

  <?php include 'footer.php';
  include 'vendor.php'; ?>
  <script src="assets/js/main.js"></script>
</body>

</html>