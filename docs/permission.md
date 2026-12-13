sudo usermod -aG www-data webgreen

Bash
# 1. Tulajdonos beállítása (webgreen felhasználó, www-data csoport)
sudo chown -R webgreen:www-data storage bootstrap/cache

# 2. Könyvtárak jogosultsága: rwxrwxr-x (775)
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;

# 3. Fájlok jogosultsága: rw-rw-r-- (664)
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;

# 4. Setgid bit beállítása a mappákra (hogy az új fájlok automatikusan www-data csoportjogot kapjanak)
sudo chmod -R g+s storage bootstrap/cache


php artisan view:clear