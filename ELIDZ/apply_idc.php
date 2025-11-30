<script>
  // helpers
  const qs = (s, r=document) => r.querySelector(s);
  const qsa = (s, r=document) => Array.from(r.querySelectorAll(s));

  // steps
  const step1 = qs('#step1');
  const step2 = qs('#step2');
  const toStep2 = qs('#toStep2');
  const backToStep1 = qs('#backToStep1');
  const saveStep1 = qs('#saveStep1');
  const form = qs('#appForm');
  const formErrors = qs('#formErrors');

  toStep2.addEventListener('click', ()=>{
    const req = ['#years','#turnover','#blackOwned','#companyName','#amountRequired'];
    const missing = req.filter(s=>{ 
      const e = qs(s); 
      return !e || (e.value || '').trim() === ''; 
    });

    if (missing.length){
      formErrors.textContent = 'Please complete required fields in Step 1.';
      window.scrollTo({top:0,behavior:'smooth'});
      return;
    }

    formErrors.textContent='';
    step1.classList.remove('active');
    step2.classList.add('active');
    window.scrollTo({top:0,behavior:'smooth'});
  });

  backToStep1.addEventListener('click', ()=>{
    step2.classList.remove('active');
    step1.classList.add('active');
    window.scrollTo({top:0,behavior:'smooth'});
  });

  saveStep1.addEventListener('click', ()=>{
    localStorage.setItem('cef_step1', JSON.stringify(collectStep1()));
    alert('Step 1 saved locally');
  });

  // file drop
  const dropZone = qs('#dropZone');
  const fileInput = qs('#fileInput');
  const fileList = qs('#fileList');
  const MAX_BYTES = 6 * 1024 * 1024 * 1024; // 6GB

  dropZone.addEventListener('click', ()=> fileInput.click());
  dropZone.addEventListener('dragover', e=>{
    e.preventDefault();
    dropZone.classList.add('dragover');
  });
  dropZone.addEventListener('dragleave', ()=> dropZone.classList.remove('dragover'));
  dropZone.addEventListener('drop', e=>{
    e.preventDefault();
    dropZone.classList.remove('dragover');
    fileInput.files = e.dataTransfer.files;
    renderFiles();
  });

  fileInput.addEventListener('change', renderFiles);

  function readableSize(b){
    const u=['B','KB','MB','GB','TB'];
    let i=0;
    while(b>=1024 && i<u.length-1){
      b/=1024;
      i++;
    }
    return b.toFixed(1)+' '+u[i];
  }

  function renderFiles(){
    fileList.innerHTML = '';

    Array.from(fileInput.files).forEach((f, i)=>{
      const div = document.createElement('div');
      div.className = 'file-item';
      div.style.padding = '6px 8px';
      div.style.border = '1px solid #eef2ff';
      div.style.marginBottom = '6px';
      div.style.borderRadius = '6px';

      div.innerHTML = `
        <strong>${f.name}</strong> 
        — <span class="muted">${readableSize(f.size)}</span>
        <button data-i="${i}" class="btn ghost" style="float:right">Remove</button>
      `;

      fileList.appendChild(div);
    });
  }

  fileList.addEventListener('click', e=>{
    if (e.target.tagName === 'BUTTON'){
      const idx = Number(e.target.getAttribute('data-i'));
      const dt = new DataTransfer();

      Array.from(fileInput.files).forEach((f,i)=>{
        if (i !== idx) dt.items.add(f);
      });

      fileInput.files = dt.files;
      renderFiles();
    }
  });

  // collect step1
  function collectStep1(){
    return {
      years: qs('#years').value,
      turnover: qs('#turnover').value,
      blackOwned: qs('#blackOwned').value,
      companyName: qs('#companyName').value,
      regNumber: qs('#regNumber').value,
      bbbee: qs('#bbbee').value,
      industry: qs('#industry').value,
      yearsExperience: qs('#yearsExperience').value,
      numEmployees: qs('#numEmployees').value,
      numTemp: qs('#numTemp').value,
      contracts: qs('#contracts').value,
      notableProjects: qs('#notableProjects').value,
      amountRequired: qs('#amountRequired').value,
      purpose: qs('#purpose').value,
      equipmentList: qs('#equipmentList').value
    };
  }

  // collect everything
  function collectAll(){
    const data = {
      step1: collectStep1(),
      contact: {
        firstName: qs('#firstName').value,
        lastName: qs('#lastName').value,
        email: qs('#appEmail').value,
        phone: qs('#appPhone').value
      },
      financials: {
        bankName: qs('#bankName').value,
        bankAccount: qs('#bankAccount').value,
        bankBranch: qs('#bankBranch').value,
        turnoverLastYear: qs('#turnoverLastYear').value
      },
      credit: {
        creditHistory: qs('#creditHistory').value,
        creditDetails: qs('#creditDetails').value,
        permits: qs('#permits').value
      },
      cofund: {
        cofund: qs('#cofund').value,
        cofundAmount: qs('#cofundAmount').value,
        repaymentTerm: qs('#repaymentTerm').value
      },
      whatsapp: (qsa('input[name="whatsapp"]:checked').map(n=>n.value)[0]) || null,
      files: Array.from(fileInput.files).map(f=>({
        name:f.name,
        size:f.size,
        type:f.type
      })),
      consent: qs('#consent').checked
    };

    return data;
  }

  // submit
  form.addEventListener('submit', e=>{
    e.preventDefault();
    formErrors.textContent = '';

    // required fields
    const req = [
      '#years','#turnover','#blackOwned','#companyName',
      '#firstName','#lastName','#appEmail','#appPhone','#consent'
    ];

    const missing = req.filter(sel=>{
      const el = qs(sel); 
      if(!el) return true;
      if(el.type === 'checkbox') return !el.checked;
      return (el.value || '').trim() === '';
    });

    if (missing.length){
      formErrors.textContent = 'Please complete all required fields.';
      window.scrollTo({top:0,behavior:'smooth'});
      return;
    }

    // file size check
    for(const f of Array.from(fileInput.files)){
      if(f.size > MAX_BYTES){
        formErrors.textContent = `${f.name} exceeds maximum file size of 6GB.`;
        return;
      }
    }

    // Show preview modal
    const payload = collectAll();
    qs('#previewJson').textContent = JSON.stringify(payload, null, 2);
    qs('#previewModal').style.display = 'flex';
  });

  qs('#closePreview').addEventListener('click', ()=>{
    qs('#previewModal').style.display = 'none';
  });
</script>
