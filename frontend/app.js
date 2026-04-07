const API_URL = '../backend/api.php?action=';
const root = document.getElementById('app-root');
const body = document.getElementById('app-body');
let currentUsername = '';

async function fetchAPI(action, formData = null) {
    let options = { method: formData ? 'POST' : 'GET' };
    if (formData) options.body = formData;
    let res = await fetch(API_URL + action, options);
    return await res.json();
}

function formatRupees(amount) {
    return '₹' + parseFloat(amount).toFixed(2);
}

function showAlert(msg, isError = true) {
    let alert = document.getElementById('main-alert');
    if (!alert) return alert(msg);
    alert.className = 'alert ' + (isError ? 'alert-error' : 'alert-success');
    alert.innerText = msg;
    alert.style.display = 'block';
    setTimeout(() => alert.style.display = 'none', 4000);
}

// ---------- ROUTES / PAGES ----------
function loadAuthPage(isSignup = false) {
    body.className = 'bg-auth';
    root.innerHTML = `
        <div class="auth-container">
            <div class="glass-panel auth-card">
                <div class="auth-header">
                    <h1>AnchorFlow</h1>
                    <p>${isSignup ? 'Create a new account' : 'Sign in to your dashboard'}</p>
                </div>
                <div id="main-alert" class="alert"></div>
                <form id="authForm" onsubmit="handleAuth(event, ${isSignup})">
                    ${isSignup ? `
                    <div class="form-group">
                        <label>Username</label><input type="text" name="username" class="form-control" required>
                    </div>` : ''}
                    <div class="form-group">
                        <label>Email</label><input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label><input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">${isSignup ? 'Sign Up' : 'Sign In'}</button>
                </form>
                <div style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem;">
                    <span style="color: var(--text-secondary);">${isSignup ? 'Already have an account?' : 'Don\'t have an account?'}</span> 
                    <a onclick="loadAuthPage(${!isSignup})">${isSignup ? 'Sign In' : 'Create one'}</a>
                </div>
            </div>
        </div>`;
}

async function handleAuth(e, isSignup) {
    e.preventDefault();
    let data = new FormData(e.target);
    let res = await fetchAPI(isSignup ? 'signup' : 'login', data);
    if (res.status === 'success') {
        if (isSignup) { showAlert("Account created! Please sign in.", false); loadAuthPage(false); }
        else { initApp(); }
    } else {
        showAlert(res.message);
    }
}

function getLayoutHTML(contentHTML, activeTab) {
    return `
    <div class="app-layout">
        <header class="topbar">
            <div class="brand"><h2>AnchorFlow</h2></div>
            <ul class="nav-links">
                <li><a onclick="loadDashboard()" class="${activeTab == 'dashboard' ? 'active' : ''}">Dashboard</a></li>
                <li><a onclick="loadInventory()" class="${activeTab == 'inventory' ? 'active' : ''}">Inventory</a></li>
                <li><a onclick="loadShipments()" class="${activeTab == 'shipments' ? 'active' : ''}">Shipments</a></li>
                <li><a onclick="loadSettings()" class="${activeTab == 'settings' ? 'active' : ''}">Settings</a></li>
                <li><a onclick="handleLogout()" style="color: var(--danger);">Logout (${currentUsername})</a></li>
            </ul>
        </header>
        <main class="main-content">
            <div id="main-alert" class="alert"></div>
            ${contentHTML}
        </main>
    </div>`;
}

async function handleLogout() {
    await fetchAPI('logout');
    loadAuthPage();
}

async function loadDashboard() {
    body.className = 'bg-dashboard';
    let res = await fetchAPI('dashboard_stats');
    currentUsername = res.username;
    let html = `
        <div class="page-header">
            <h1>Dashboard</h1><span class="badge badge-delivered">System Online</span>
        </div>
        <div class="dashboard-grid">
            <div class="glass-panel stat-card"><span class="stat-title">Total Inventory Items</span><span class="stat-value">${res.total_items || 0}</span></div>
            <div class="glass-panel stat-card"><span class="stat-title">Total Inventory Value</span><span class="stat-value" style="color:var(--success)">${formatRupees(res.total_value || 0)}</span></div>
            <div class="glass-panel stat-card"><span class="stat-title">Pending Shipments</span><span class="stat-value" style="color:var(--warning)">${res.pending_shipments || 0}</span></div>
            <div class="glass-panel stat-card"><span class="stat-title">Total Shipments</span><span class="stat-value" style="color:#818cf8">${res.total_shipments || 0}</span></div>
        </div>
        <div class="glass-panel">
            <h3>Recent Activity</h3>
            <p style="color:var(--text-secondary); margin-top:1rem;">Welcome back, ${res.username}! You are interacting with the AnchorFlow SPA.</p>
        </div>`;
    root.innerHTML = getLayoutHTML(html, 'dashboard');
}

async function loadInventory() {
    body.className = 'bg-inventory';
    let res = await fetchAPI('get_inventory');
    let rows = res.data.map(r => `
        <tr class="searchable-row">
            <td>${r.sku}</td><td style="font-weight:500;">${r.name}</td>
            <td><span class="badge" style="background:rgba(255,255,255,0.1)">${r.category}</span></td>
            <td>${r.quantity} ${r.quantity < 5 ? '<span class="badge badge-danger" style="margin-left:0.5rem;font-size:0.65rem;">Low Stock</span>' : ''}</td>
            <td style="color:var(--success)">${formatRupees(r.price)}</td>
            <td style="color:var(--warning)">${formatRupees(r.quantity * r.price)}</td>
            <td class="action-links">
                <a onclick='invForm(${JSON.stringify(r)})'>Edit</a> | 
                <a style="color:var(--danger)" onclick="deleteItem('delete_item', ${r.id}, loadInventory)">Delete</a>
            </td>
        </tr>`).join('');

    let html = `
        <div class="page-header">
            <h1>Inventory</h1>
            <div style="display:flex;gap:1rem;">
                <a href="api.php?action=export" target="_blank" class="btn" style="background:transparent;border:1px solid var(--border);width:auto;">Export CSV</a>
                <a onclick="invForm()" class="btn btn-primary" style="width:auto;">+ Add Item</a>
            </div>
        </div>
        <div id="inv-form-container" class="hidden"></div>
        <div id="inv-list-container">
            <div class="search-container glass-panel" style="padding:1rem;margin-bottom:2rem;"><input type="text" onkeyup="filterRows(this, '#inv-tbody')" class="search-input" placeholder="Search..."></div>
            <div class="glass-panel table-container">
                <table><thead><tr><th>SKU</th><th>Name</th><th>Category</th><th>Qty</th><th>Price</th><th>Value</th><th>Actions</th></tr></thead><tbody id="inv-tbody">${rows}</tbody></table>
            </div>
        </div>`;
    root.innerHTML = getLayoutHTML(html, 'inventory');
}

function invForm(item = null) {
    document.getElementById('inv-list-container').classList.add('hidden');
    let c = document.getElementById('inv-form-container');
    c.classList.remove('hidden');
    c.innerHTML = `
        <div class="glass-panel">
            <form onsubmit="submitForm(event, '${item ? 'edit_item' : 'add_item'}', loadInventory)">
                ${item ? `<input type="hidden" name="id" value="${item.id}">` : ''}
                <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" value="${item ? item.name : ''}" required></div>
                <div class="form-group"><label>SKU</label><input type="text" name="sku" class="form-control" value="${item ? item.sku : ''}" required></div>
                <div class="form-group"><label>Category</label><input type="text" name="category" class="form-control" value="${item ? item.category : ''}"></div>
                <div class="form-group"><label>Qty</label><input type="number" name="quantity" class="form-control" value="${item ? item.quantity : 0}" required></div>
                <div class="form-group"><label>Price</label><input type="number" step="0.01" name="price" class="form-control" value="${item ? item.price : '0.00'}" required></div>
                <button type="submit" class="btn btn-primary">Save</button><a onclick="loadInventory()" class="btn" style="background:transparent;border:1px solid var(--border);margin-top:1rem;">Cancel</a>
            </form>
        </div>`;
}

async function loadShipments() {
    body.className = 'bg-shipment';
    let res = await fetchAPI('get_shipments');
    let rows = res.data.map(r => `
        <tr class="searchable-row">
            <td style="font-family:monospace;">${r.tracking_number}</td><td>${r.origin}</td><td>${r.destination}</td>
            <td><span class="badge ${r.status == 'Delivered' ? 'badge-delivered' : r.status == 'Shipped' ? 'badge-shipped' : 'badge-pending'}">${r.status}</span></td>
            <td style="color:var(--success)">${formatRupees(r.cost)}</td>
            <td class="action-links">
                <a onclick='shipForm(${JSON.stringify(r)})'>Edit</a> | 
                <a style="color:var(--danger)" onclick="deleteItem('delete_shipment', ${r.id}, loadShipments)">Delete</a>
            </td>
        </tr>`).join('');

    let html = `
        <div class="page-header"><h1>Shipments</h1><a onclick="shipForm()" class="btn btn-primary" style="width:auto;">+ New Shipment</a></div>
        <div id="ship-form-container" class="hidden"></div>
        <div id="ship-list-container">
            <div class="search-container glass-panel" style="padding:1rem;margin-bottom:2rem;"><input type="text" onkeyup="filterRows(this, '#ship-tbody')" class="search-input" placeholder="Search..."></div>
            <div class="glass-panel table-container">
                <table><thead><tr><th>Tracking #</th><th>Origin</th><th>Destination</th><th>Status</th><th>Cost</th><th>Actions</th></tr></thead><tbody id="ship-tbody">${rows}</tbody></table>
            </div>
        </div>`;
    root.innerHTML = getLayoutHTML(html, 'shipments');
}

function shipForm(item = null) {
    document.getElementById('ship-list-container').classList.add('hidden');
    let c = document.getElementById('ship-form-container');
    c.classList.remove('hidden');
    let opts = ['Pending', 'Shipped', 'In Transit', 'Delivered', 'Returned'];
    let optsHtml = opts.map(o => `<option value="${o}" ${item && item.status == o ? 'selected' : ''}>${o}</option>`).join('');
    c.innerHTML = `
        <div class="glass-panel">
            <form onsubmit="submitForm(event, '${item ? 'edit_shipment' : 'add_shipment'}', loadShipments)">
                ${item ? `<input type="hidden" name="id" value="${item.id}">` : ''}
                <div class="form-group"><label>Tracking</label><input type="text" name="tracking_number" class="form-control" value="${item ? item.tracking_number : ''}" required></div>
                <div class="form-group"><label>Origin</label><input type="text" name="origin" class="form-control" value="${item ? item.origin : ''}" required></div>
                <div class="form-group"><label>Destination</label><input type="text" name="destination" class="form-control" value="${item ? item.destination : ''}" required></div>
                <div class="form-group"><label>Status</label><select name="status" class="form-control">${optsHtml}</select></div>
                <div class="form-group"><label>Cost (₹)</label><input type="number" step="0.01" name="cost" class="form-control" value="${item ? item.cost : '0.00'}" required></div>
                <button type="submit" class="btn btn-primary">Save</button><a onclick="loadShipments()" class="btn" style="background:transparent;border:1px solid var(--border);margin-top:1rem;">Cancel</a>
            </form>
        </div>`;
}

async function loadSettings() {
    body.className = 'bg-setting';
    let res = await fetchAPI('get_settings');
    let html = `
        <div class="page-header"><h1>Settings</h1></div>
        <div class="glass-panel" style="max-width:600px;">
            <form onsubmit="submitForm(event, 'update_settings', loadSettings)">
                <div class="form-group"><label>Username</label><input type="text" class="form-control" value="${res.data.username}" disabled style="opacity:0.7"></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="${res.data.email}" required></div>
                <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" placeholder="Blank to keep current"></div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>`;
    root.innerHTML = getLayoutHTML(html, 'settings');
}

// Shared Utils
async function submitForm(e, action, callback) {
    e.preventDefault();
    let res = await fetchAPI(action, new FormData(e.target));
    if (res.status === 'success') { callback(); setTimeout(() => showAlert("Success!", false), 300); }
    else { showAlert(res.message); }
}

async function deleteItem(action, id, callback) {
    let data = new FormData(); data.append('id', id);
    let res = await fetchAPI(action, data);
    if (res.status === 'success') callback();
    else showAlert(res.message);
}

function filterRows(input, tbodySelector) {
    let filter = input.value.toLowerCase();
    document.querySelectorAll(`${tbodySelector} .searchable-row`).forEach(r => {
        r.style.display = r.innerText.toLowerCase().includes(filter) ? '' : 'none';
    });
}

// App Init
async function initApp() {
    let res = await fetchAPI('check_auth');
    if (res.logged_in) { loadDashboard(); } else { loadAuthPage(); }
}

initApp();
