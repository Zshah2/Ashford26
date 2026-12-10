(() => {
  const data = window.ashfordCreateSectionData || {};
  const form = document.getElementById('ashford-create-section-form');
  if (!form) return;
  const field = name => form.querySelector(`[name="${name}"]`);
  const course = field('course_id'), daysField = field('meeting_days'), first = field('time_slot_id');
  const second = field('time_slot_id_2'), faculty = field('faculty_id'), roomType = field('room_type'), room = field('room_id');
  const submit = form.querySelector('[type="submit"]');
  const byId = (rows, key, id) => rows.filter(row => String(row[key]) === String(id));
  const dayNames = Object.fromEntries((data.days || []).map(row => [row.time_Slot_ID, row.day_Of_Week]));
  const slots = data.slots || [], assignments = data.assignments || [];
  const periods = data.periods || [];
  const minute = value => { const [h,m] = String(value).split(':').map(Number); return (h || 0) * 60 + (m || 0); };
  const periodRows = id => byId(periods, 'time_Slot_ID', id);
  const slotDuration = id => periodRows(id).reduce((sum,p) => sum + Math.max(0, minute(p.end_Time)-minute(p.start_Time)), 0);
  const getPattern = id => {
    const names = byId(data.days || [], 'time_Slot_ID', id).map(row => row.day_Of_Week).sort();
    if (names.length === 1 && names[0] === 'Friday') return 'fri';
    if (names.join('|') === 'Monday|Wednesday') return 'mw';
    if (names.join('|') === 'Thursday|Tuesday') return 'tth';
    return 'other';
  };
  const overlap = (a,b) => {
    if (!a || !b) return false;
    const da = byId(data.days || [], 'time_Slot_ID', a).map(x => String(x.day_ID));
    const db = byId(data.days || [], 'time_Slot_ID', b).map(x => String(x.day_ID));
    const pa = periodRows(a), pb = periodRows(b);
    if (!da.length || !db.length || !pa.length || !pb.length) return true;
    return da.some(d => db.includes(d)) && pa.some(x => pb.some(y => minute(x.start_Time)<minute(y.end_Time) && minute(y.start_Time)<minute(x.end_Time)));
  };
  const slotsOf = section => [section.time_Slot_ID, section.time_Slot_ID_2].filter(x => Number(x) > 0);
  const conflicts = (section, ids) => slotsOf(section).some(old => ids.some(next => overlap(old,next)));
  const selectOption = (select, value, label, metadata={}) => {
    const option = document.createElement('option'); option.value = String(value); option.textContent = label;
    Object.entries(metadata).forEach(([key,val]) => option.setAttribute(`data-${key.replace(/[A-Z]/g,m=>'-'+m.toLowerCase())}`, String(val)));
    select.append(option); return option;
  };
  const status = (id, text) => { const node = document.getElementById(id); if (node) node.textContent = text; };
  const setButton = (button, selected) => { button.setAttribute('aria-pressed', selected ? 'true' : 'false'); };
  const secondWrap = document.getElementById('create-second-slot-field');
  const dayButtons = [...form.querySelectorAll('[data-meeting-day]')];
  const clean = select => { select.replaceChildren(new Option('Select…','')); };

  const courseSearch = document.getElementById('course-search');
  const courseMatches = document.createElement('div');
  courseMatches.className = 'section-course-matches';
  courseMatches.hidden = true;
  courseSearch?.after(courseMatches);

  function filterCourseOptions() {
    if (!courseSearch) return;
    const query = courseSearch.value.trim().toLocaleLowerCase();
    courseMatches.replaceChildren();
    courseMatches.hidden = !query;
    if (!query) return;

    const matches = [...course.options].filter(option =>
      option.value && option.textContent.toLocaleLowerCase().includes(query)
    );
    const chooseCourse = option => {
      course.value = option.value;
      courseSearch.value = '';
      filterCourseOptions();
      course.dispatchEvent(new Event('change', {bubbles: true}));
      course.focus();
    };
    const count = document.createElement('p');
    count.setAttribute('role', 'status');
    count.textContent = matches.length > 8
      ? `Showing 8 of ${matches.length} matches. Keep typing to narrow the results.`
      : matches.length === 0 ? 'No matching courses.' : `${matches.length} matching course(s)`;
    courseMatches.append(count);
    for (const option of matches.slice(0, 8)) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'section-course-match';
      button.textContent = option.textContent;
      button.addEventListener('click', () => chooseCourse(option));
      courseMatches.append(button);
    }
  }
  courseSearch?.addEventListener('input', filterCourseOptions);
  courseSearch?.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !courseMatches.hidden) {
      courseSearch.value = '';
      filterCourseOptions();
    } else if (event.key === 'Enter' && courseSearch.value.trim()) {
      event.preventDefault();
      courseMatches.querySelector('button')?.focus();
    }
  });
  course.addEventListener('change', () => {
    if (!course.value || !courseSearch) return;
    courseSearch.value = '';
    filterCourseOptions();
  });
  form.addEventListener('reset', () => setTimeout(filterCourseOptions, 0));

  // Re-fetch live catalog data whenever the Create Section panel is opened.
  async function refreshCreateSectionCourses() {
    const endpoint = window.ashfordCreateSectionData?.coursesEndpoint;
    if (!endpoint) return;
    try {
      const response = await fetch(endpoint, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
      if (!response.ok) throw new Error('Course list refresh failed');
      const result = await response.json();
      if (!Array.isArray(result.courses)) throw new Error('Invalid course list response');
      data.courses = result.courses;
      window.ashfordCreateSectionData.courses = result.courses;
      const selected = course.value;
      course.replaceChildren(new Option('Select course', ''));
      result.courses.forEach(row => selectOption(course, row.course_ID, `${row.course_ID} — ${row.course_Name}`, {
        dept: row.dept_ID, deptName: row.dept_Name, courseCredits: row.course_Credits
      }));
      if (result.courses.some(row => String(row.course_ID) === String(selected))) course.value = selected;
      filterCourseOptions();
      course.dispatchEvent(new Event('change', {bubbles: true}));
      document.dispatchEvent(new CustomEvent('ashford:section-courses-refreshed', {detail: {count: result.courses.length}}));
    } catch (error) {
      status('create-course-department', 'Course list could not refresh. Reload the page and try again.');
    }
  }
  window.ashfordRefreshCreateSectionCourses = refreshCreateSectionCourses;
  window.addEventListener('storage', event => {
    if (event.key === 'ashfordCourseCatalogUpdated') refreshCreateSectionCourses();
  });
  window.addEventListener('focus', () => {
    if (!document.getElementById('sections-panel-create')?.hidden) refreshCreateSectionCourses();
  });
  filterCourseOptions();

  function clearDownstream() {
    const hadFaculty = Boolean(faculty.value);
    faculty.value = ''; room.value = ''; faculty.disabled = true; room.disabled = true;
    roomType.disabled = true;
    if (hadFaculty) faculty.dispatchEvent(new Event('change', {bubbles: true}));
    status('create-capacity-total','—'); status('create-seats-available','—');
  }
  const eligibleBySlot = new Map();
  function eligibleFaculty(member, ids = [first.value, second.value]) {
    const courseRow = (data.courses || []).find(row => String(row.course_ID) === course.value);
    if (!courseRow || !(data.facultyDepartments || []).some(row => Number(row.faculty_ID) === Number(member.faculty_ID) && Number(row.dept_ID) === Number(courseRow.dept_ID))) return false;
    const load = data.workloads?.[member.faculty_ID]?.['2'];
    if (!load || load.teaching_credits == null) return false;
    const relevantAvailability = (data.availability || []).filter(row => Number(row.faculty_ID) === Number(member.faculty_ID) && (row.semester_ID == null || Number(row.semester_ID) === 2));
    const candidateMeetings = ids.filter(x=>Number(x)>0).flatMap(id => byId(data.days || [],'time_Slot_ID',id).flatMap(day => periodRows(id).map(p=>({day:Number(day.day_ID),start:p.start_Time,end:p.end_Time}))));
    if (relevantAvailability.length && !candidateMeetings.every(meeting => relevantAvailability.some(a => Number(a.day_ID) === meeting.day && String(a.start_Time) <= String(meeting.start) && String(a.end_Time) >= String(meeting.end)))) return false;
    return !assignments.some(section => Number(section.faculty_ID) === Number(member.faculty_ID) && conflicts(section,ids));
  }
  function refreshFaculty() {
    faculty.replaceChildren(new Option('Select eligible instructor',''));
    const eligible = (eligibleBySlot.get(String(first.value)) || []).slice().sort((a,b) => Number(data.workloads?.[b.faculty_ID]?.['2']?.teaching_credits || 0) - Number(data.workloads?.[a.faculty_ID]?.['2']?.teaching_credits || 0));
    eligible.forEach(member => {
      const load = data.workloads?.[member.faculty_ID]?.['2'];
      selectOption(faculty,member.faculty_ID,`${member.name} — ${load?.employment_type || 'Unknown'} · ${load?.teaching_credits ?? 'Unknown'} teaching credits · ${load?.assigned_sections ?? 0} sections`, {facultyName: member.name, recordedType: member.recorded_type});
    });
    faculty.disabled = eligible.length === 0;
    status('create-instructor-filter-message',eligible.length ? `${eligible.length} instructor(s) match department and availability; workload is shown from highest to lowest.` : 'No instructor has a verifiable workload and matching department and availability.');
    if (!eligible.length) { room.disabled=true; return; }
    refreshRooms();
  }
  function refreshRooms() {
    room.replaceChildren(new Option('Select available room',''));
    const active = assignments.filter(section => conflicts(section,[first.value,second.value]));
    const rooms = (data.rooms || []).filter(item => item.type === roomType.value && Number(item.capacity) >= 5 && !active.some(section => Number(roomType.value === 'lab' ? section.lab_ID : section.lecture_ID) === Number(item.value)));
    rooms.forEach(item => selectOption(room,item.value,`${item.label} — capacity ${item.capacity}`,{capacity:item.capacity,roomType:item.type}));
    room.disabled = !faculty.value || rooms.length === 0;
    status('create-room-availability',rooms.length ? `${rooms.length} available room(s) with capacity for at least five.` : 'No available room meets the capacity and schedule requirements.');
    if (!rooms.length) return;
    const cap = Math.min(10,Number(rooms[0].capacity));
    status('create-capacity-total',String(rooms[0].capacity)); status('create-enrolled-count','0'); status('create-seats-available',String(cap));
    status('create-enrollment-validation','New section starts with zero enrollments; roster limits are 5–10 when students register.');
  }
  function refreshFirstSlots() {
    clean(first); first.disabled = !course.value || !daysField.value;
    const pattern = daysField.value, credits = Number(course.selectedOptions[0]?.dataset.courseCredits || 0);
    const allowed = slots.filter(item => getPattern(item.time_Slot_ID) === pattern && (pattern !== 'fri' || slotDuration(item.time_Slot_ID) === 100) && (pattern === 'fri' || credits !== 4 || slotDuration(item.time_Slot_ID) >= 100));
    allowed.forEach(item => {
      const ids = [item.time_Slot_ID];

      if (pattern === 'fri') {
        const pairMap = {17:18,19:20,21:22,23:24};
        const next = pairMap[Number(item.time_Slot_ID)];

        if (!next || !slots.some(slot =>
          Number(slot.time_Slot_ID) === next &&
          getPattern(slot.time_Slot_ID) === 'fri' &&
          slotDuration(slot.time_Slot_ID) === 100
        )) return;

        ids.push(next);
      }

      const members = (data.faculty || []).filter(
        member => eligibleFaculty(member, ids)
      );

      eligibleBySlot.set(String(item.time_Slot_ID), members);
      const count = members.length;

      const option = selectOption(
        first,
        item.time_Slot_ID,
        item.label + ' — ' + count + ' eligible faculty'
      );

      option.disabled = count === 0;
    });
    status('create-schedule-availability',allowed.length ? `${allowed.length} first meeting slot(s) meet this course’s schedule rules.` : 'No time slots match this course and meeting pattern.');
    secondWrap.hidden = pattern !== 'fri'; second.disabled = pattern !== 'fri';
    second.replaceChildren(new Option(pattern === 'fri' ? 'Select second consecutive slot' : 'No second slot required','0'));
    first.value = '';
    clearDownstream();
  }
  function refreshSecondSlots() {
    if (daysField.value !== 'fri') { second.value='0'; return; }
    const firstId = Number(first.value), pairMap = {17:18,19:20,21:22,23:24};
    const expected = pairMap[firstId];
    second.replaceChildren(new Option('Select second consecutive slot','0'));
    const match = slots.find(item => Number(item.time_Slot_ID) === expected && getPattern(item.time_Slot_ID) === 'fri' && slotDuration(item.time_Slot_ID) === 100);
    if (match) selectOption(second,match.time_Slot_ID,match.label);
    second.disabled = !match;
    if (match) second.value = String(match.time_Slot_ID);
    status('create-schedule-availability',match ? 'Consecutive Friday sessions total 200 minutes.' : 'No consecutive 100-minute Friday pair is available.');
  }
  function refreshValidation() {
    const valid = !!course.value && !!daysField.value && !!first.value && (daysField.value !== 'fri' || Number(second.value) > 0) && !!faculty.value && !!room.value;
    submit.disabled = !valid;
    if (valid && Number(course.selectedOptions[0]?.dataset.courseCredits || 0) === 4 && daysField.value === 'fri' && slotDuration(first.value)+slotDuration(second.value) !== 200) submit.disabled = true;
  }
  course.addEventListener('change', () => {
    const row = (data.courses || []).find(item => String(item.course_ID) === course.value);
    status('create-course-department',row?.dept_Name || 'Select a course'); status('create-course-credits',row ? String(row.course_Credits) : '—');
    dayButtons.forEach(button => { button.disabled = !row; setButton(button,false); }); daysField.value=''; refreshFirstSlots(); refreshValidation();
  });
  dayButtons.forEach(button => button.addEventListener('click', () => {
    if (button.disabled) return;
    daysField.value = button.dataset.meetingDay; dayButtons.forEach(item=>setButton(item,item===button)); refreshFirstSlots(); refreshValidation();
  }));
  first.addEventListener('change', () => { clearDownstream(); refreshSecondSlots(); if (first.value && (daysField.value !== 'fri' || Number(second.value)>0)) refreshFaculty(); refreshValidation(); });
  second.addEventListener('change', () => { clearDownstream(); if (first.value && Number(second.value)>0) refreshFaculty(); refreshValidation(); });
  faculty.addEventListener('change', () => { roomType.disabled=!faculty.value; room.disabled=true; if(faculty.value) refreshRooms(); refreshValidation(); });
  roomType.addEventListener('change', () => { if(faculty.value) refreshRooms(); refreshValidation(); });
  room.addEventListener('change',refreshValidation);
  form.addEventListener('reset',()=>setTimeout(()=>{dayButtons.forEach(b=>{b.disabled=true;setButton(b,false)});daysField.value='';first.replaceChildren(new Option('Select meeting days first',''));secondWrap.hidden=true;second.replaceChildren(new Option('Select first Friday time slot first','0'));clearDownstream();refreshValidation();},0));
  if (course.value) course.dispatchEvent(new Event('change', {bubbles: true}));
  refreshValidation();
})();

// Manual section number availability
(function () {
    function initSectionLocks() {
        const section = document.getElementById('section_no');
        if (!section || !section.form) return;

        const form = section.form;
        const course = form.elements.namedItem('course_id');
        const semester = form.elements.namedItem('semester_id');

        if (!course || !semester) return;

        function updateSectionLocks() {
            const taken = window.ashfordCreateSectionData?.taken || [];

            const used = new Set(taken.filter(row =>
                String(row.course_ID) === String(course.value) &&
                String(row.semester_ID) === String(semester.value)
            ).map(row => Number(row.section_No)));

            section.disabled = !course.value || !semester.value;

            for (const option of section.options) {
                if (!option.value) continue;

                const number = Number(option.value);
                const locked = used.has(number);
                const label = String(number).padStart(3, '0');

                option.disabled = locked;
                option.textContent = locked
                    ? label + ' - Already assigned'
                    : label;
            }

            if (section.selectedOptions[0]?.disabled) {
                section.value = '';
            }
        }

        course.addEventListener('change', updateSectionLocks);
        semester.addEventListener('change', updateSectionLocks);
        updateSectionLocks();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSectionLocks);
    } else {
        initSectionLocks();
    }
})();
