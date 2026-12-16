RashTech Gadget Repair Management System - code files
Tested on Laravel 13.46 (PHP 8.3) and matched screen by screen to the approved UI/UX design.

These folders match a fresh Laravel project. Follow the online guide for each step.
Shortcut: after steps 1 to 4 of the guide, copy the folders in this zip
(app, bootstrap, database, public, resources, routes) into your Laravel project folder
and choose "Replace the files in the destination". Then run:

  composer dump-autoload
  php artisan migrate:fresh --seed
  php artisan serve

Not in this zip (edit them by hand, guide steps 3 and 4): .env, composer.json, config/app.php

Demo accounts (password Password123!):
  rashid@rashtech.ph        Owner (Tatak, Rashid)
  mark.santos@rashtech.ph   Employee, Boulevard Going Magsaysay
  jessa.v@rashtech.ph       Employee, NCCC Main
  ana.reyes@gmail.com       Customer (Reyes, Ana)
