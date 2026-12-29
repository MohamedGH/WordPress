(function () {
  'use strict';
  function normalize(value) {
    return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
  }
  function initStockFilters() {
    const root=document.querySelector('.lc-stock-admin'); if(!root) return;
    const rows=Array.from(root.querySelectorAll('[data-stock-product-row]'));
    const search=root.querySelector('[data-stock-search]');
    const status=root.querySelector('[data-stock-status-filter]');
    const results=root.querySelector('[data-stock-product-results]');
    const empty=root.querySelector('[data-stock-product-empty]');
    const quick=Array.from(root.querySelectorAll('[data-stock-filter-button]'));
    function update() {
      const term=normalize(search ? search.value : '');
      const selected=status ? status.value : 'all'; let count=0;
      rows.forEach(row=>{
        const textMatch=!term || normalize(row.textContent).includes(term);
        const statusMatch=selected==='all' || row.dataset.stockStatus===selected;
        row.hidden=!(textMatch && statusMatch); if(!row.hidden) count++;
      });
      if(results) results.textContent=count+' / '+rows.length+' produit(s) affiché(s)';
      if(empty) empty.hidden=count>0;
      quick.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.stockFilterButton===selected)));
    }
    if(search) search.addEventListener('input',update);
    if(status) status.addEventListener('change',update);
    quick.forEach(button=>button.addEventListener('click',()=>{
      if(status) status.value=button.dataset.stockFilterButton;
      update();
      const table=root.querySelector('.lc-stock-products-table');
      if(table) table.scrollIntoView({behavior:'smooth',block:'start'});
    }));
    update();
    const movementRows=Array.from(root.querySelectorAll('[data-stock-movement-row]'));
    const movementSearch=root.querySelector('[data-stock-movement-search]');
    const movementResults=root.querySelector('[data-stock-movement-results]');
    if(movementSearch) {
      function updateMovements() {
        const term=normalize(movementSearch.value); let count=0;
        movementRows.forEach(row=>{row.hidden=!!term && !normalize(row.textContent).includes(term);if(!row.hidden)count++;});
        if(movementResults) movementResults.textContent=count+' / '+movementRows.length+' mouvement(s) affiché(s)';
      }
      movementSearch.addEventListener('input',updateMovements); updateMovements();
    }
  }
  function initInventoryFilters() {
    const root=document.querySelector('.lc-inventories'); if(!root) return;
    const cards=Array.from(root.querySelectorAll('[data-inventory-card]'));
    const search=root.querySelector('[data-inventory-search]');
    const status=root.querySelector('[data-inventory-status-filter]');
    const results=root.querySelector('[data-inventory-results]');
    const empty=root.querySelector('[data-inventory-empty]');
    const quick=Array.from(root.querySelectorAll('[data-inventory-filter-button]'));
    function update() {
      const term=normalize(search ? search.value : '');
      const selected=status ? status.value : 'all'; let count=0;
      cards.forEach(card=>{
        const textMatch=!term || normalize(card.textContent).includes(term);
        const statusMatch=selected==='all' || card.dataset.inventoryStatus===selected;
        card.hidden=!(textMatch && statusMatch); if(!card.hidden) count++;
      });
      if(results) results.textContent=count+' / '+cards.length+' inventaire(s) affiché(s)';
      if(empty) empty.hidden=count>0;
      quick.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.inventoryFilterButton===selected)));
    }
    if(search) search.addEventListener('input',update);
    if(status) status.addEventListener('change',update);
    quick.forEach(button=>button.addEventListener('click',()=>{
      if(status) status.value=button.dataset.inventoryFilterButton;
      update();
      const list=root.querySelector('.lc-inventory-list');
      if(list) list.scrollIntoView({behavior:'smooth',block:'start'});
    }));
    update();
  }
  function init(){initStockFilters();initInventoryFilters();}
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init,{once:true}); else init();
}());
