# AL-NASRI – Qajeelfama Fayyadamaa fi Fe'insa Online (Complete Guide)

---

## 1. Seensa Sirna AL-NASRI
**AL-NASRI** sirna galmee barattootaa Jammaa Al-Nasrii (PHP 8.0, MySQL `alnasri_db`, PDO, Bootstrap 5, Chart.js) irratti ijaarameedha.

- **Fuula Galmee Barattootaa (Local):** `http://localhost/AL-NASRI/`
- **Fuula Seensa Admin (Local):** `http://localhost/AL-NASRI/admin_login.php`

---

## 2. Qajeelfama Galmee Barattootaa (`index.php`)
Barataan kamuu yeroo `http://localhost/AL-NASRI/` banu unka **Google Forms-style** dirreewwan 5n kana guuta:
1. **Full Name** – Maqaa guutuu
2. **University** – Maqaa yuunivarsiitii barataan barreessu
3. **Department** – Maqaa muummee barataan barreessu
4. **Gender** – `Male` ykn `Female`
5. **Phone Number** – Lakkoofsa bilbilaa (fkn. `0912345678` ykn `+251912345678`)

Erga **Submit** tuqamee booda deetaan kallattiin kuusaa deetaa `alnasri_db` keessatti kuufama; yoo irra deebi'amee refresh godhame garuu lammata hin galmaa'u.

---

## 3. Qajeelfama Admin Dashboard (`admin_login.php` & `admin_dashboard.php`)

### A. Seensa Admin (`admin_login.php`)
- **Username** fi **Password** keessaniin seenaa (mallattoo ijaa `👁` tuquun password ilaaluu dandeessu).
- Akkaawuntiin jalqabaa (`Super Admin`) keessan yeroo fe'amu isinitti kennameera; seenaa booda **My Profile** keessaa jijjiiruu dandeessu.

### B. Kutaalee Sidebar
1. **Dashboard:** Baay'ina barattootaa (`Total`, `Male`, `Female`, `Universities`, `Departments`), chaartiiwwan Chart.js 3n, barattoota dhihoo galmaa'an (`1, 2, 3, 4...`), fi sochii sirnaa.
2. **Students:** Barattoota hunda ilaaluu, maqaa ykn bilbilaan barbaaduu, University/Department/Gender tiin filter gochuu, **Add Student** tiin harkaatiin dabaluu, **View / Edit / Delete** gochuu, fi **Export CSV** / **Export Excel (.xls)** baasuu.
3. **Universities & Departments:** Yuunivarsiitiiwwan fi muummeewwan dabaluu, gulaaluu, `Active`/`Inactive` gochuu, fi haquu.
4. **Admin Management (Super Admin qofa):** Admin haaraa uumuu, hayyama (permissions) kennuu, password jijjiiruu, `Active`/`Disabled` gochuu, fi haquu.
5. **Reports:** Gabaasa barattootaa PDF maxxansuuf (`Print PDF`) ykn CSV/Excel buusuuf.
6. **Notifications:** Akeekkachiisaa fi sochii sirnaa ilaaluu, `Resolve` gochuu, tokko tokkoon haquu (**Delete**), ykn hunda haquu (**Clear All**).
7. **My Profile:** Maqaa guutuu, Username, suuraa profile (**Profile Photo**), fi **Password** keessan jijjiiruu.
8. **System Settings (Super Admin qofa):**
   - **Branding & Logo:** Loogoo fe'uu, guddina (`Width`/`Height`) sirreessuu, fi fuula galmee / seensa admin irratti mul'achuu ykn dhokachuu to'achuu.
   - **Registration & Admin Login Backgrounds:** Suuraa duubaa (background image) fi halluu adda addaa fuula galmee fi fuula seensa adminiif kophaa kophaatti fe'uu, `Overlay Opacity`, `Position`, fi `Size` sirreessuu.
   - **Theme Colors & Live Preview:** Halluuwwan jijjiiruun dura **Live Preview** irratti ilaaluu, **Save Appearance Changes** tuquu, ykn **Restore Defaults** deebisuu.
9. **Logout:** Sirna keessaa nagayaan bahuu.

---

## 4. Qajeelfama Online Irratti Fe'uu (Production Deployment)

Faayiloonni fe'insaaf qophaa'an:
- **Project ZIP:** `backups/ALNASRI_deploy_ready.zip`
- **Database SQL:** `database/alnasri_db_production.sql`

### Tarkaanfiiwwan Fe'insaa (cPanel / VPS):
1. **Hosting:** Hosting **PHP 8.0+** fi **MySQL/MariaDB** deeggaru banaa.
2. **Database Import:** cPanel -> **MySQL Databases** keessatti database fi user uumaa; sana booda **phpMyAdmin** keessatti `database/alnasri_db_production.sql` **Import** godhaa.
3. **Faayiloota Extract Gochuu:** `backups/ALNASRI_deploy_ready.zip` gara `public_html/` ol-kaa'aatii **Extract** godhaa.
4. **Qindaa'ina (`config/secrets.php`):**
   - `config/secrets.php` server irratti banaatii `db` (`host`, `name`, `user`, `pass`) production keessan galchaa.
   - `app_key` jecha iccitii dheeraa haaraa kaa'aa.
   - `.htaccess` keessatti `SetEnv APP_ENV production` dabalaa.
5. **SSL / HTTPS:** Hosting irraa **Let's Encrypt SSL** banaa (`https://domainkeessan.com`).
6. **Mirkaneessa:** `https://domainkeessan.com/` (galmee barattootaa) fi `https://domainkeessan.com/admin_login.php` banaatii yaalaa.
