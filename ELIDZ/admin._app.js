/* admin_app.js
   Shared JS for admin pages.
   NOTE: Replace the localStorage access with API calls (fetch / axios) when backend is ready.
*/

(function(){
  // Helper: ensure admin logged in
  function ensureAdmin() {
    const current = JSON.parse(localStorage.getItem('currentUser'));
    if(!current || current.role !== 'admin') {
      alert('Admin login required.');
      window.location.href = 'login.html';
      throw new Error('not admin');
    }
    return current;
  }

  // Mock: load registered users (replace with API)
  function loadUsers() {
    return JSON.parse(localStorage.getItem('registeredUsers')) || [];
  }

  // Mock: load submitted applications array
  function loadApplications() {
    return JSON.parse(localStorage.getItem('submittedApplications')) || [];
  }

  // Save users/applications (replace with API)
  function saveUsers(users){ localStorage.setItem('registeredUsers', JSON.stringify(users)); }
  function saveApplications(apps){ localStorage.setItem('submittedApplications', JSON.stringify(apps)); }

  // UTIL: CSV export
  function exportCSV(filename, rows){
    const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
  }

  // UTIL: simple chart loader (Chart.js must be loaded by page)
  function initChart(ctx, type, data, options){
    if(!window.Chart) return null;
    return new Chart(ctx, { type, data, options });
  }

  // Expose API for pages
  window.AdminApp = {
    ensureAdmin, loadUsers, loadApplications, saveUsers, saveApplications,
    exportCSV, initChart
  };
})();
