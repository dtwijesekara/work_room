// Member 5 - staff panels (Administrator, Manager, Support Agent) and their actions.
async function staffPanels(role, summaries) {
    let html='';
        if (role==='Administrator') {
            const data=await API.get('admin-data');
            summaries.push(['Clients',data.clients.length],['Freelancers',data.freelancers.length],['Complaints',data.complaints.length]);
            for(const [key,kind,id,name] of [['clients','client','client_id','email'],['freelancers','freelancer','freelancer_id','display_name']]) {
                html+=panel(key==='clients'?'Clients':'Freelancers',table(data[key],[[key==='clients'?'Email':'Name',name],['Status','account_status']],r=>btn('Change status',kind,r[id])));
            }
            html+=panel('Complaints',table(data.complaints,[['Assignment','assignment_id'],['Details','details'],['Status','status']],r=>btn('Handle','handle',r.complaint_id)));
            html+=panel('Service and skill catalogues',btn('Add service','service')+btn('Add skill','catalogue-skill'));
        }
        if(role==='Administrator'||role==='Manager') {
            const data=await API.get('reports');
            if(role==='Manager') summaries.push(['Projects',data.projects.total],['Clients',data.clients.total],['Freelancers',data.freelancers.total],['Platform revenue',money(data.payments.platform_revenue)]);
            html+=panel('Platform reports',`<div class="dash-metrics">${[['Projects',data.projects.total],['Open',data.projects.open_count],['In progress',data.projects.active_count],['Completed',data.projects.completed_count],['Freelancers',data.freelancers.total],['Clients',data.clients.total],['Gross payments',money(data.payments.gross)],['Platform revenue',money(data.payments.platform_revenue)]].map(([k,v])=>`<div><small>${k}</small><strong>${esc(v)}</strong></div>`).join('')}</div>`+table(data.monthly_revenue,Object.keys(data.monthly_revenue[0]||{}).map(k=>[k.replaceAll('_',' '),k])));
        }
        if(role==='Support Agent') html+=panel('Complaints (read only)',table(await API.get('complaints'),[['Project','title'],['Details','details'],['Status','status']]));
    return html;
}
function changeStatus(kind, id) { form('Change account status',select('Status','status',['Active','Suspended','Closed'].map(x=>[x,x])),'account-status',{kind,id},data=>data,'put'); }
Object.assign(actions, {
    handle(id) { form('Handle complaint',select('Status','status',['Open','Under review','Resolved','Rejected'].map(x=>[x,x])),'handle-complaint',{complaint_id:id}); },
    client(id) { changeStatus('client',id); },
    freelancer(id) { changeStatus('freelancer',id); },
    service() { form('Add service',field('Service name','service_name','text','maxlength="80"')+area('Description','description',300),'services'); },
    'catalogue-skill'() { form('Add skill',field('Skill name','skill_name','text','maxlength="60"'),'skills'); }
});
