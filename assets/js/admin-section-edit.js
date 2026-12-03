(() => {
  const data = window.ashfordSectionEditData || {};
  const minutes = value => { const [h,m] = String(value).split(':').map(Number); return (h||0)*60+(m||0); };
  const rows = (list,key,id) => (list||[]).filter(row => String(row[key])===String(id));
  const periods = id => rows(data.periods,'time_Slot_ID',id);
  const duration = id => periods(id).reduce((sum,p)=>sum+minutes(p.end_Time)-minutes(p.start_Time),0);
  const names = id => rows(data.days,'time_Slot_ID',id).map(row=>row.day_Of_Week);
  const pattern = id => { const n=names(id).sort().join('|'); return n==='Friday'?'fri':n==='Monday|Wednesday'?'mw':n==='Thursday|Tuesday'?'tth':'other'; };
  const overlap = (a,b) => {
    if(!a||!b)return false;
    const da=rows(data.days,'time_Slot_ID',a).map(x=>String(x.day_ID)),db=rows(data.days,'time_Slot_ID',b).map(x=>String(x.day_ID));
    const pa=periods(a),pb=periods(b);
    if(!da.length||!db.length||!pa.length||!pb.length)return true;
    return da.some(d=>db.includes(d))&&pa.some(x=>pb.some(y=>minutes(x.start_Time)<minutes(y.end_Time)&&minutes(y.start_Time)<minutes(x.end_Time)));
  };
  const meetingSlots = section => [section.time_Slot_ID,section.time_Slot_ID_2].filter(x=>Number(x)>0);
  const slotsOverlap = (section,proposed) => meetingSlots(section).some(a=>proposed.some(b=>overlap(a,b)));
  document.querySelectorAll('.ashford-edit-dialog').forEach(dialog=>{
    const form=dialog.querySelector('form'),q=name=>form.querySelector(`[name="${name}"]`);
    const course=q('course_id'),sectionNo=q('section_no'),faculty=q('faculty_id'),semester=q('semester_id'),slot=q('time_slot_id'),slot2=q('time_slot_id_2'),wrap=slot2.closest('.meeting-slot-control'),type=q('room_type'),room=q('room_id'),seats=q('seats');
    const crn=Number(q('crn').value),locked=dialog.dataset.locked==='1',enrolled=Number(dialog.dataset.enrolled||0),save=form.querySelector('[type="submit"]'),summary=dialog.querySelector('.section-validation-summary');
    const original={};['course_id','section_no','faculty_id','semester_id','time_slot_id','time_slot_id_2','room_type','room_id'].forEach(n=>original[n]=q(n).value);
    const notes={};
    const note=(input,text,kind)=>{let el=notes[input.name];if(!el){el=document.createElement('small');input.insertAdjacentElement('afterend',el);notes[input.name]=el;}el.className='field-validation '+kind;el.textContent=text;};
    const own=()=> (data.sections||[]).filter(s=>Number(s.CRN)!==crn&&Number(s.semester_ID)===Number(semester.value));
    const candidateSlots=()=>[slot.value,slot2.value].filter(x=>Number(x)>0);
    const courseCredits=()=>Number(data.courseCredits?.[course.value]||0);
    function slotRule(id){const p=pattern(id);if(!['fri','mw','tth'].includes(p))return false;if(p==='fri'&&duration(id)!==100)return false;if(p!=='fri'&&courseCredits()===4&&duration(id)<100)return false;return true;}
    function fridayPairValid(){return pattern(slot.value)!=='fri'||({17:18,19:20,21:22,23:24}[Number(slot.value)]===Number(slot2.value)&&duration(slot.value)===100&&duration(slot2.value)===100);}
    function conflicts(){return own().filter(s=>slotsOverlap(s,candidateSlots()));}
    function facultyEligible(member){
      if(!member?.value)return false;
      if(!(data.departments||[]).some(x=>String(x.faculty_ID)===member.value&&String(x.course_ID)===course.value))return false;
      const availability=(data.availability||[]).filter(x=>Number(x.faculty_ID)===Number(member.value)&&(x.semester_ID==null||Number(x.semester_ID)===Number(semester.value)));
      if(availability.length){
        const meetings=candidateSlots().flatMap(id=>rows(data.days,'time_Slot_ID',id).flatMap(day=>periods(id).map(p=>({day:Number(day.day_ID),start:p.start_Time,end:p.end_Time}))));
        if(!meetings.every(m=>availability.some(a=>Number(a.day_ID)===m.day&&String(a.start_Time)<=String(m.start)&&String(a.end_Time)>=String(m.end))))return false;
      }
      const load=data.facultyWorkloads?.[member.value]?.[semester.value];
      if(!load||load.teaching_credits==null)return false;
      if(load.teaching_credits==null)return false;
      return !own().some(s=>Number(s.faculty_ID)===Number(member.value)&&slotsOverlap(s,candidateSlots()));
    }
    function refreshSecond(){
      const fri=pattern(slot.value)==='fri';wrap.hidden=!fri;
      if(!fri){slot2.value='0';slot2.disabled=true;return;}
      slot2.disabled=false;
      const wanted={17:18,19:20,21:22,23:24}[Number(slot.value)];
      [...slot2.options].forEach(o=>{if(o.value==='0'){o.hidden=false;o.disabled=true;return;}const valid=Number(o.value)===wanted&&pattern(o.value)==='fri'&&duration(o.value)===100;o.hidden=!valid;o.disabled=!valid;});
      if(wanted&&slot2.querySelector(`option[value="${wanted}"]`)&&!slot2.querySelector(`option[value="${wanted}"]`).disabled)slot2.value=String(wanted);else slot2.value='0';
    }
    function refreshMeeting(){
      const all=candidateSlots().map(id=>rows(data.slotLabels,'time_Slot_ID',id)[0]?.label||'').filter(Boolean);
      const dayNode=dialog.querySelector('[data-meeting-days]'),timeNode=dialog.querySelector('[data-meeting-time]');
      if(dayNode)dayNode.textContent=all.map(label=>label.split(/\s+/)[0]).join(' + ')||'Select time slot';
      if(timeNode)timeNode.textContent=all.join(' then ')||'Select time slot';
    }
    function refreshFacultyOptions(){
      [...faculty.options].forEach(o=>{if(!o.value)return;const ok=facultyEligible(o);o.hidden=!ok;o.disabled=!ok;});
      if(faculty.selectedOptions[0]?.disabled)faculty.value='';
    }
    function refreshRooms(){
      const conflictsAtTime=conflicts();
      [...room.options].forEach(o=>{if(!o.value)return;const cap=Number(o.dataset.capacity||0),sameType=o.dataset.roomType===type.value;const inUse=conflictsAtTime.some(s=>Number(type.value==='lab'?s.lab_ID:s.lecture_ID)===Number(o.value));const ok=sameType&&cap>=5&&!inUse;o.hidden=!ok;o.disabled=!ok;});
      if(room.selectedOptions[0]?.disabled)room.value='';
      const capacity=Math.min(10,Number(room.selectedOptions[0]?.dataset.capacity||0));seats.value=String(Math.max(0,capacity-enrolled));
    }
    function validate(){
      let ok=true;
      if(locked){summary.textContent='Semester schedule is locked. No section assignment fields can be changed.';summary.className='section-validation-summary pending';save.disabled=true;return false;}
      for(const [input,message] of [[course,'Choose a course.'],[sectionNo,'Enter a positive section number.'],[faculty,'Choose an eligible instructor.'],[slot,'Choose a meeting time.'],[room,'Choose an available room.']]){if(!input.value||(input===sectionNo&&(!Number.isInteger(Number(input.value))||Number(input.value)<1))){note(input,message,'bad');ok=false;}}
      if(slot.value&&!slotRule(slot.value)){note(slot,'This time slot does not meet the course duration or meeting pattern rules.','bad');ok=false;}
      if(pattern(slot.value)==='fri'&&!fridayPairValid()){note(slot2,'Select the consecutive Friday slot; both sessions must total 200 minutes.','bad');ok=false;}
      if(pattern(slot.value)!=='fri'&&Number(slot2.value)>0){note(slot2,'A second slot is only allowed for Friday sections.','bad');ok=false;}
      if(course.value&&sectionNo.value&&(data.numberReservations||[]).some(s=>Number(s.CRN)!==crn&&String(s.course_ID)===course.value&&Number(s.section_No)===Number(sectionNo.value)&&Number(s.semester_ID)===Number(semester.value))){note(sectionNo,'This section number is already used for this course and semester.','bad');ok=false;}
      if(faculty.value&&!facultyEligible(faculty.selectedOptions[0])){note(faculty,'Instructor department, availability, workload, or schedule conflicts with this assignment.','bad');ok=false;}
      if(room.value&&room.selectedOptions[0]?.disabled){note(room,'The room is unavailable, undersized, or conflicts with another section.','bad');ok=false;}
      if(semester.value!==original.semester_id){note(semester,'Changing the semester of an existing section is not supported.','bad');ok=false;}
      if(room.value&&Number(room.selectedOptions[0]?.dataset.capacity||0)<enrolled){note(room,'The selected room cannot hold current enrollment.','bad');ok=false;}
      summary.textContent=ok?'Valid inputs. Server will recheck all constraints before saving.':'Please correct the highlighted fields.';summary.className='section-validation-summary '+(ok?'ok':'bad');save.disabled=!ok;return ok;
    }
    function update(){refreshSecond();refreshMeeting();refreshFacultyOptions();refreshRooms();validate();}
    if(locked){
      const warning=document.createElement('div');warning.className='locked-note';warning.textContent='Fall 2026 is locked. Section assignment fields are view-only.';form.insertBefore(warning,form.firstElementChild);
      ['course_id','section_no','faculty_id','semester_id','time_slot_id','time_slot_id_2','room_type','room_id'].forEach(n=>{const input=q(n),hidden=document.createElement('input');hidden.type='hidden';hidden.name=n;hidden.value=input.value;form.append(hidden);input.disabled=true;});
    } else {
      slot.addEventListener('change',()=>{if(pattern(slot.value)==='fri')slot2.value='0';update();});
      slot2.addEventListener('change',update);course.addEventListener('change',update);faculty.addEventListener('change',update);type.addEventListener('change',update);room.addEventListener('change',update);sectionNo.addEventListener('input',validate);
      update();
    }
    form.addEventListener('submit',e=>{if(!validate())e.preventDefault();});
  });
})();
