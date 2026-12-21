@extends('layouts.app')

@section('content')
    @include('primary-outputs.styles')
    <div class="po pb-8 {{ \App\Support\ResponsiveView::isPhone(request()) ? 'mx-3 mt-3' : 'mt-6' }}" lang="th">
        <svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" aria-hidden="true" style="position:absolute">
            <symbol id="po-reset" viewBox="0 0 24 24"><path d="M3 11a9 9 0 1 1 3 8M3 4v7h7"/></symbol>
            <symbol id="po-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></symbol>
            <symbol id="po-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
            <symbol id="po-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></symbol>
            <symbol id="po-activity" viewBox="0 0 24 24"><path d="M2 12h5l3-9 4 18 3-9h5"/></symbol>
            <symbol id="po-file" viewBox="0 0 24 24"><path d="M14 3H5v18h14V8l-5-5zm0 0v6h5M9 13h6m-6 4h4"/></symbol>
            <symbol id="po-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2c0-3 3-5 8-5s8 2 8 5v2"/></symbol>
            <symbol id="po-x" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
            <symbol id="po-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></symbol>
            <symbol id="po-arrow" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
        </svg>

        <header class="po-head">
            <h1>ติดตามผลงานหลัก</h1>
            <div class="po-actions">
                <button type="button" class="po-btn" data-open="po-guide"><svg><use href="#po-clock"/></svg>เกณฑ์แสดงสถานะ</button>
            </div>
        </header>

        @if ($errors->any())
            <p class="po-error" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($selfOnly)
            <p class="po-scope">แสดงเฉพาะภารกิจ FTE ของคุณ</p>
        @endif
        <section class="po-panel" aria-label="โครงการและผลงาน">
            @include('primary-outputs.filters')
            <div class="po-feedback" role="status" aria-live="polite" aria-atomic="true"></div>
            <div id="po-results">
                <div id="po-summary">@include('primary-outputs.summary')</div>
                <div id="po-data">@include('primary-outputs.results')</div>
            </div>
        </section>

        <dialog class="po-dialog po-guide" id="po-guide" aria-labelledby="po-guide-title">
            <header><h2 id="po-guide-title">เกณฑ์การแสดงสถานะ</h2><button class="po-close" type="button" aria-label="ปิด" data-close><svg><use href="#po-x"/></svg></button></header>
            <div class="po-content">
                <h3>เลือกผลงานและอ่านยอดสรุป</h3>
                <p>เปิดตัวกรอง “ประเภทผลงาน” แล้วติ๊กประเภทที่ต้องการ หรือเลือก “ทุกประเภท” เพื่อดูทั้ง 3 ประเภท โครงการจะนับว่าเผยแพร่ครบเมื่อมีผลงานเผยแพร่แล้วอย่างน้อยหนึ่งรายการในทุกประเภทที่เลือก</p>
                <p>กดชื่อโครงการหรือ “ดูข้อมูล” เพื่อดูเส้นเวลาทั้ง 3 ประเภทและช่วงงานทั้งหมดของโครงการ</p>
                <h3>สถานะโครงการและกำหนดปิดโครงการ</h3>
                <p>“สถานะโครงการ” ใช้สถานะที่ทีมบันทึกไว้ เช่น เก็บข้อมูล หรือวิเคราะห์ข้อมูล ส่วน “กำหนดปิดโครงการ” ใช้ดูว่าโครงการถึงกำหนดหรือปิดไปแล้วหรือยัง</p>
                <p>“{{ $phases['open'] }}” รวมวันครบกำหนดตามสัญญา (BC103) หากพ้นวันนั้นแล้วยังไม่ได้ปิด จะอยู่ในกลุ่ม “{{ $phases['past'] }}” หากไม่ทราบวัน จะขึ้นว่า “{{ $phases['undated'] }}”</p>
                <p>โครงการที่ปิดหรือยกเลิกแล้วใช้สถานะที่บันทึกในโครงการ แม้ไม่ระบุวันสิ้นสุด</p>
                <h3>ผู้มีส่วนร่วมและช่วงงาน</h3>
                <p>รายชื่อและช่วงงานมาจากภารกิจในแผน FTE หากมีหลายช่วงจะแสดงช่วงปัจจุบันก่อน ตามด้วยช่วงที่กำลังจะเริ่ม หรือช่วงล่าสุดที่สิ้นสุดแล้ว</p>
                <p>“สิ้นสุดภาระกิจ” หมายถึงผ่านวันสิ้นสุดตามแผนของบุคคลนั้นแล้ว งานอาจยังดำเนินอยู่ ให้ดูสถานะผลงานประกอบ</p>
                <p>“ยังไม่ระบุผู้มีส่วนร่วม” หมายถึงไม่พบชื่อในแผนสำหรับภารกิจนี้ จึงยังบอกไม่ได้ว่าใครกำลังทำงานอยู่</p>
                <h3>เมื่อไรจึงนับว่าเผยแพร่แล้ว</h3>
                <p>ระบบนับจากชื่อผลงานและวันเผยแพร่ที่ถูกต้องไม่เกินวันนี้ หากพบสถานะต่อไปนี้ในวงเล็บของชื่อหรือระบุไว้ชัดเจนในรายละเอียด ระบบจะไม่นับรายการนั้นในยอดเผยแพร่ แม้มีวันที่แล้ว</p>
                <ul>
                    <li><b>{{ $outputStages['planning'] }}</b> เช่น (planning), (draft), (อยู่ระหว่างจัดทำ)</li>
                    <li><b>{{ $outputStages['submitted'] }}</b> เช่น (submitted)</li>
                    <li><b>{{ $outputStages['review'] }}</b> เช่น (under review) หรือรอพิจารณาจากวารสาร</li>
                    <li><b>{{ $outputStages['awaiting'] }}</b> เช่น (accepted), (in press)</li>
                    <li><b>{{ $outputStages['unpublished'] }}</b> เช่น (rejected), (withdrawn)</li>
                </ul>
                <p>ถ้าชื่อหรือวันที่ไม่ครบ หรือวันที่ยังมาไม่ถึง ระบบจะแสดงเหตุผลในช่องสถานะของผลงานแต่ละรายการ</p>
                <p>เมื่อเผยแพร่จริง ให้ลบสถานะเดิมออกจากชื่อและรายละเอียด แล้วบันทึกวันเผยแพร่จริงในโครงการ</p>
                <p>หากประเภทเดียวกันมีหลายรายการ ระบบใช้วันเผยแพร่ครั้งแรกที่เข้าเกณฑ์ และแสดงงานที่ยังดำเนินอยู่แยกกัน “ยังไม่พบผลงาน” หมายถึงไม่มีรายการของประเภทนั้นในโครงการ แม้มีชื่อผู้ร่วมงานใน FTE</p>
                <h3>กำหนดส่ง</h3>
                <ol>
                    <li><b>สิ้นสุดโครงการ</b> กำหนดส่ง {{ $types['EA102'] }} (EA102) และ {{ $types['EA106'] }} (EA106) อิงวันสิ้นสุดตามสัญญา BC103 รวมการขยายเวลาที่อนุมัติแล้ว</li>
                    <li><b>ร่างบทความแรก (First draft)</b> ภายใน 6 เดือนหลังรายงานเสร็จ</li>
                    <li><b>ส่งบทความ (Submission)</b> ภายใน 6 เดือนหลังร่างแรกเสร็จ จากนั้นติดตามการเผยแพร่{{ $types['EA101'] }} (EA101) โดยไม่มีเส้นตายเพิ่มเติม</li>
                </ol>
                <p>กำหนดร่างแรกเป็นค่าประมาณจากวันเผยแพร่ผลงาน EA102 ครั้งแรก ระบบเดิมไม่ได้เก็บวันร่างเสร็จหรือวันส่งบทความ จึงคำนวณสถานะเกินกำหนดเฉพาะ EA102 และ EA106</p>
            </div>
        </dialog>
    </div>
    @include('primary-outputs.scripts')
@endsection
