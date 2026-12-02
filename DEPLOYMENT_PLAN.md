# Barangay Tawang Health System — Deployment plan

1. Back up the existing project and export the database in phpMyAdmin. Keep backups private.
2. Extract this project into a test folder in XAMPP htdocs. Start Apache and MySQL. Check dbconn.php against the existing barangay_health_db database. The uploaded ZIP has no SQL schema; do not delete or recreate the existing database.
3. Review existing household numbers and register missing households in Admin > Households before resident registration. Existing resident links use household_no. Resolve duplicate supply batch labels and duplicate resident name/contact combinations before using searchable transactions.
4. Test all five roles, active/inactive account management, household registration and membership, resident registration/profile, consultation statistics, vaccination, appointments, stock-in/out, and printed reports. Disable browser Headers and footers when printing.
5. For production, use a supported PHP/MySQL server with HTTPS, restricted database credentials, protected backups, and access limited to authorized staff. Do not expose XAMPP or phpMyAdmin publicly. Change default credentials and disable display_errors.
6. Train health staff using test data, obtain approval from the barangay and responsible privacy personnel, and migrate verified records securely.
7. Deploy after acceptance testing. Monitor errors, perform regular backups and test restoration. If deployment fails, restore the prior application and database backup together as appropriate.
