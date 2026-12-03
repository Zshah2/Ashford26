(() => {
  const primary=document.querySelector('#master-time-slot-id-2')?.form?.querySelector('[name="time_slot_id"]');
  const second=document.getElementById('master-time-slot-id-2'),wrap=document.getElementById('master-second-slot-wrap');
  if(!primary||!second||!wrap)return;
  const pair={17:18,19:20,21:22,23:24};
  const refresh=()=>{
    const isFriday=/\bFri\b/i.test(primary.selectedOptions[0]?.textContent||'');
    wrap.hidden=!isFriday;
    if(!isFriday){second.value='0';return;}
    const expected=pair[Number(primary.value)];
    [...second.options].forEach(option=>{if(option.value==='0')return;const valid=Number(option.value)===expected;option.hidden=!valid;option.disabled=!valid;});
    if(expected&&second.querySelector(`option[value="${expected}"]`)&&!second.querySelector(`option[value="${expected}"]`).disabled)second.value=String(expected);
  };
  primary.addEventListener('change',refresh);refresh();
})();
