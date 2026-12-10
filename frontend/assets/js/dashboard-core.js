// Member 1 - dashboard shell: shared helpers, navigation, view switching, overview, dialog/form helpers and click handling.
// Panel content lives in dashboard-client.js (Member 3), dashboard-freelancer.js (Member 4) and dashboard-staff.js (Member 5).
let currentUser = null;
let dashboardVersion = 0;
const dashboard = $('#dashboard');
const dialog = $('#workDialog');
const work = $('#workContent');
const esc = value => escapeHTML(value ?? '—');
const money = value => 'LKR ' + Number(value || 0).toLocaleString('en-LK', {minimumFractionDigits:2, maximumFractionDigits:2});
const btn = (label, action, id='') => `<button type="button" class="btn btn-light" data-action="${action}" data-id="${Number(id)||0}">${label}</button>`;
const field = (label, name, type='text', extra='') => `<label>${label}<input name="${name}" type="${type}" required ${extra}></label>`;
const area = (label,name,max) => `<label>${label}<textarea name="${name}" required maxlength="${max}"></textarea></label>`;
const select = (label,name,options) => `<label>${label}<select name="${name}" required>${options.map(([v,t])=>`<option value="${esc(v)}">${esc(t)}</option>`).join('')}</select></label>`;
const amount = (label,name) => field(label,name,'number','min="0.01" max="9999999999.99" step="0.01"');
function table(rows, columns, actions) {
    if (!rows.length) return '<p class="empty">No records yet.</p>';
    return `<div class="table-scroll"><table><thead><tr>${columns.map(([label])=>`<th>${label}</th>`).join('')}${actions?'<th>Actions</th>':''}</tr></thead><tbody>${rows.map(row=>`<tr>${columns.map(([,key])=>`<td>${typeof key==='function'?esc(key(row)):esc(row[key])}</td>`).join('')}${actions?`<td class="row-actions">${actions(row)}</td>`:''}</tr>`).join('')}</tbody></table></div>`;
}
const panelKeys = {'Account':'account','My projects':'my-projects','My skills':'my-skills','Proposals':'proposals','Assignments':'assignments','Payment history — simulation only':'payments','Reviews':'reviews','Complaints':'complaints','Clients':'clients','Freelancers':'manage-freelancers','Service and skill catalogues':'catalogues','Platform reports':'reports','Complaints (read only)':'complaints'};
const panel = (title, content) => `<section class="dash-panel" data-view="${panelKeys[title]}"><h3>${title}</h3>${content}</section>`;
const workspaceMenus = {
    Client: [['my-projects','My projects'],['proposals','Proposals'],['assignments','Assignments'],['payments','Payments'],['reviews','Reviews'],['complaints','Complaints']],
    Freelancer: [['my-skills','My skills'],['proposals','My proposals'],['assignments','Assignments'],['payments','Payments'],['reviews','Reviews'],['complaints','Complaints']],
    Administrator: [['clients','Clients'],['manage-freelancers','Freelancers'],['complaints','Complaints'],['catalogues','Manage catalogue'],['reports','Reports']],
    Manager: [['reports','Reports']],
    'Support Agent': [['complaints','Complaints']]
};
const publicMenus = [['home','Home'],['projects','Browse projects'],['freelancers','Find freelancers'],['services','Services']];
function workspaceLinks() {
    return currentUser ? [['dashboard','Overview'],...(workspaceMenus[currentUser.role]||[]),['account','My account']] : [];
}
function navGroup(title, links) {
    return `<div class="nav-group"><p>${title}</p>${links.map(([key,label])=>`<a href="#${key}" data-nav="${key}"><span>${label}</span></a>`).join('')}</div>`;
}
function renderNavigation() {
    $('#sideNav').innerHTML=(currentUser?navGroup('Workspace',workspaceLinks()):'')+navGroup('Marketplace',publicMenus);
    $('#accountLabel').textContent=currentUser?currentUser.role:'';
    $('#accountLabel').classList.toggle('hidden',!currentUser);
    $('#homeRegister').classList.toggle('hidden',!!currentUser);
}
function renderView() {
    const menus=[...workspaceLinks(),...publicMenus];
    let key=location.hash.slice(1)|| (currentUser?'dashboard':'home');
    if(!menus.some(([k])=>k===key)) key=currentUser?'dashboard':'home';
    const isPublic=publicMenus.some(([k])=>k===key);
    for(const [k] of publicMenus) $('#'+k).classList.toggle('hidden',k!==key);
    dashboard.classList.toggle('hidden',isPublic);
    dashboard.querySelectorAll('[data-view]').forEach(p=>p.classList.toggle('hidden',p.dataset.view!==key));
    const label=menus.find(([k])=>k===key)[1];
    $('#pageCrumb').textContent=label;
    const heading=$('#workspaceTitle'); if(heading) heading.textContent=key==='dashboard'?'Overview':label;
    document.querySelectorAll('[data-nav]').forEach(a=>{const active=a.dataset.nav===key;a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');});
    document.body.classList.remove('menu-open');$('#menuToggle').setAttribute('aria-expanded','false');
    window.scrollTo(0,0);
}
window.addEventListener('hashchange',renderView);
$('#menuToggle').onclick=()=>{const open=document.body.classList.toggle('menu-open');$('#menuToggle').setAttribute('aria-expanded',String(open));};
function overview(profile, summaries) {
    const name=profile.display_name||profile.full_name||profile.registered_name||profile.name||currentUser.email||currentUser.role;
    return `<section data-view="dashboard" class="overview"><div class="welcome"><p class="eyebrow">${esc(currentUser.role.toUpperCase())} WORKSPACE</p><h2>Welcome, ${esc(name)}</h2><p>Manage your account and work using the sections in the sidebar.</p></div>${summaries.length?`<div class="dash-metrics">${summaries.map(([label,value])=>`<div><small>${label}</small><strong>${esc(value)}</strong></div>`).join('')}</div>`:''}<h3>Quick access</h3><div class="home-links">${(workspaceMenus[currentUser.role]||[]).map(([key,label])=>`<a href="#${key}"><strong>${label}</strong><b>Open →</b></a>`).join('')}</div></section>`;
}
function setUser(user) {
    currentUser = user;
    dashboardVersion++;
    dashboard.classList.toggle('hidden', !user);
    $('#dashboardLink').classList.toggle('hidden', !user);
    $('#loginOpen').classList.toggle('hidden', !!user);
    $('#registerOpen').classList.toggle('hidden', !!user);
    $('#logoutBtn').classList.toggle('hidden', !user);
    $('#footerRegister').classList.toggle('hidden', !!user);
    renderNavigation();
    if (user) loadDashboard(); else { dashboard.innerHTML=''; if(dialog.open) dialog.close(); }
    renderView();
}
async function loadDashboard() {
    if (!currentUser) return;
    const version = ++dashboardVersion;
    const role = currentUser.role;
    dashboard.innerHTML=`<h1>Workspace</h1><p>Loading account data…</p>`;
    try {
        const profile=await API.get('profile');
        let summaries=[];
        let html=panel('Account',`<p>${esc(profile.display_name||profile.full_name||profile.registered_name||profile.name)} · ${esc(profile.email)}</p>`);
        if (role==='Client' || role==='Freelancer') {
            const work=await loadWorkData();
            summaries.push(['Proposals',work.proposals.length],['Assignments',work.assignments.length],['Complaints',work.complaints.length]);
            const first=role==='Client'?await clientProjectsPanel():await freelancerSkillsPanel();
            summaries.unshift(first.summary);
            html+=first.html;
            html+=proposalsPanel(role,work.proposals);
            html+=assignmentsPanel(role,work.assignments);
            html+=paymentsPanel(work.payments);
            html+=reviewsPanel(work.reviews);
            html+=complaintsPanel(work.complaints);
        }
        if (role==='Administrator' || role==='Manager' || role==='Support Agent') html+=await staffPanels(role,summaries);
        if(version===dashboardVersion) {dashboard.innerHTML=`<div class="section-heading"><div><p class="eyebrow">${esc(role.toUpperCase())} WORKSPACE</p><h1 id="workspaceTitle">Overview</h1></div>${btn('Refresh','refresh')}</div>${overview(profile,summaries)}${html}`;renderView();}
    } catch(e) { if(version===dashboardVersion) dashboard.innerHTML=`<h2>Dashboard</h2><p class="form-message">${esc(e.message)}</p>${btn('Retry','refresh')}`; }
}
function show(title,content) {
    work.innerHTML=`<h2>${esc(title)}</h2>${content}`;
    if(!dialog.open) dialog.showModal();
}
function form(title, fields, route, base={}, transform=data=>data, method='post') {
    show(title,`<form id="workForm">${fields}<button class="btn btn-dark" type="submit">Save</button><p class="form-message" role="alert"></p></form>`);
    $('#workForm').onsubmit=async e=>{
        e.preventDefault();
        const f=e.currentTarget, submit=f.querySelector('button');
        submit.disabled=true;
        try {
            await API[method](route,{...base,...transform(Object.fromEntries(new FormData(f)))});
            dialog.close();toast('Saved successfully.');await Promise.all([loadDashboard(),loadProjects(),loadFreelancers(),loadServices()]);
        } catch(err) { f.querySelector('.form-message').textContent=err.message; }
        finally { submit.disabled=false; }
    };
}
// Each member registers the actions for their own panels with Object.assign(actions,{...}).
const actions = {};
async function action(name,id) {
    if(name==='refresh') return loadDashboard();
    if(actions[name]) return actions[name](id);
}
$('#workClose').onclick=()=>dialog.close();
document.addEventListener('click',async e=>{
    const b=e.target.closest('[data-action],[data-project]');
    if(!b)return;
    b.disabled=true;
    try {await action(b.dataset.action||'details',Number(b.dataset.id||b.dataset.project));}
    catch(err){toast(err.message);}
    finally {b.disabled=false;}
});

renderNavigation();
renderView();
