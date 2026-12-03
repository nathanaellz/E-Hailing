-- =============================================================
--  Migration 011 — Medical check-up report & PSV licence documents, sample driver files
--  For databases created before this feature. Fresh installs do NOT need this.
--
--  1. Drivers now upload 3 documents besides the 4 car photos: the PUSPAKOM inspection
--     certificate, a medical check-up report and their PSV (Public Service Vehicle) licence.
--  2. The demo drivers get SAMPLE car photos and documents (assets/samples/drivers/*.jpg).
--     Documents a driver already uploaded are kept (INSERT IGNORE).
--  Drivers must now be at least 21 (MIN_DRIVER_AGE in includes/driver_profile.php).
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\011_driver_medical_psv_documents.sql
-- =============================================================

USE crab_db;

ALTER TABLE driver_documents
  MODIFY doc_type ENUM('car_front','car_back','car_left','car_right','puspakom','medical','psv') NOT NULL;

-- Sample files for the demo drivers (fictional, watermarked SAMPLE — made by database/samples/make-sample-files.ps1)
INSERT IGNORE INTO driver_documents (driver_id, doc_type, file_path, original_name, mime_type, file_size, uploaded_at)
SELECT d.id, s.doc_type, s.file_path, s.original_name, 'image/jpeg', s.file_size, d.created_at
FROM (
          SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56216 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54953 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57526 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57874 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ahmad-faizal-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152968 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ahmad-faizal-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142514 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ahmad-faizal-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108720 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56500 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 53989 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/lim-chee-keong-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152578 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/lim-chee-keong-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142695 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/lim-chee-keong-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108924 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 53283 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 51851 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 54521 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 54451 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/rajesh-kumar-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152760 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/rajesh-kumar-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142707 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/rajesh-kumar-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108694 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/nor-azlina-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 59440 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/nor-azlina-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 56609 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/nor-azlina-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 59408 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/nor-azlina-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 59339 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/nor-azlina-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152877 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/nor-azlina-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143314 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/nor-azlina-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108661 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 55623 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 52144 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56949 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56886 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/tan-boon-huat-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153096 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/tan-boon-huat-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142941 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/tan-boon-huat-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109394 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 46951 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 49012 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56087 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56306 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 154612 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143316 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109915 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 53690 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 52390 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 54521 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 54451 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/wong-kah-wai-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153772 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/wong-kah-wai-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143152 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/wong-kah-wai-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109166 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 57071 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54503 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/saravanan-muthu-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153068 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/saravanan-muthu-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143186 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/saravanan-muthu-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109314 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56171 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54757 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57526 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57874 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/hidayah-yusof-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152478 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/hidayah-yusof-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143211 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/hidayah-yusof-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108890 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56531 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54022 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ong-jun-hao-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152613 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ong-jun-hao-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142442 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ong-jun-hao-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108715 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 46447 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 48095 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 55154 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 55333 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 154047 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143021 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109374 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56382 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 53989 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57580 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57564 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/cheryl-ng-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152436 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/cheryl-ng-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142678 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/cheryl-ng-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108529 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 55357 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 51839 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56949 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56886 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ganesh-pillay-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152379 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ganesh-pillay-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142457 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ganesh-pillay-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108478 AS file_size
) s
JOIN drivers d ON d.email = s.email;
