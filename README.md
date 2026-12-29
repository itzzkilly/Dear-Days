# Dear Days

A personal journal, calendar, task planner, and customization application built
with PHP and MySQL.

## Run locally with XAMPP

1. Place this folder in `C:\xampp\htdocs\Dear-Days`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open `http://localhost/Dear-Days/index.php`.

The app creates the local `dear_days` database and required tables on first
request. Local demo accounts are created on a new database:

- User: `jamie` / `deardays123`
- Administrator: `admin` / `admin123`

## Deploy to ByetHost

1. Create a MySQL database and user in the ByetHost control panel. Note the
   database host, full database name (including any account prefix), username,
   and password shown there.
2. In `config/db.php`, replace the local database constants with those values
   and set `DB_CREATE_DATABASE` to `false`. The database must already exist;
   the app will create its tables using the hosting database user.
3. In `config/bootstrap.php`, change `APP_ENV` from `local` to `production`.
   This prevents the known local demo accounts from being created on the live
   site. Register your own account after deploying, then make it an admin in
   phpMyAdmin by running:

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
   ```

4. Upload the contents of this project (including `config`, `includes`,
   `assets`, and `sql`) to the site's document root, commonly `htdocs`. Put
   `index.php` directly in that root if you want the site at the domain root.
   Do not upload the `.git` directory.
5. Open your site's URL. If needed, use phpMyAdmin to import `sql/schema.sql`
   into the database you created, then reload the site.

The app derives its URL base from the location of `index.php`, so it works from
the domain root or a subfolder. Use the exact MySQL host and credentials shown
in the hosting panel; they are not necessarily `localhost`.