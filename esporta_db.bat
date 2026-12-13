@echo off
rem --------------------------------------------------------------
rem Esporta la sola struttura di secure_photos_db (nessun dato)
rem e aggiunge un utente predefinito per ogni ruolo.
rem --------------------------------------------------------------

set "nomedb=secure_photos_db"
set "hash=$argon2id$v=19$m=65536,t=4,p=1$aFVEbXlENnpDUDM1cVZTcw$VE7C9cSB5FMWsas3CX39A//2uv56L6xwTn4YzprNKM0"

rem Valori della colonna `role`: devono coincidere con quelli usati dal codice
set "ruolo_normale=NORMAL"
set "ruolo_premium=PRIVILEGED"
set "ruolo_admin=ADMIN"

rem --------------------------------------------------------------

echo esportazione del database '%nomedb%' in corso...
echo premere il tasto invio alla richiesta della password di root
.\tools\xampp\mysql\bin\mysqldump -u root -p --no-data --default-character-set=utf8mb4 --result-file=tmp.sql %nomedb%
if errorlevel 1 goto errore

rem Sostituisce il charset armscii8 e toglie i contatori AUTO_INCREMENT
powershell -NoProfile -Command "$t = [IO.File]::ReadAllText('tmp.sql'); $t = $t -replace 'armscii8','utf8mb4' -replace 'character_set_client = utf8\b','character_set_client = utf8mb4' -replace ' AUTO_INCREMENT=\d+',''; [IO.File]::WriteAllText('tmp.sql', $t)"
if errorlevel 1 goto errore

> %nomedb%.sql echo DROP DATABASE if exists %nomedb%;
>> %nomedb%.sql echo CREATE DATABASE %nomedb% DEFAULT CHARACTER SET utf8mb4;
>> %nomedb%.sql echo USE %nomedb%;
type tmp.sql >> %nomedb%.sql

>> %nomedb%.sql echo.
>> %nomedb%.sql echo -- Utenti predefiniti
>> %nomedb%.sql echo INSERT INTO `users` (`username`, `password`, `email`, `role`) VALUES
>> %nomedb%.sql echo ('Normal', '%hash%', 'normal@normal.it', '%ruolo_normale%'),
>> %nomedb%.sql echo ('Privileged', '%hash%', 'privileged@privileged.it', '%ruolo_premium%'),
>> %nomedb%.sql echo ('Admin', '%hash%', 'admin@admin.it', '%ruolo_admin%');

del /Q tmp.sql
echo ...esportazione terminata.
goto fine

:errore
echo ERRORE: esportazione non riuscita, %nomedb%.sql non e' stato modificato.
if exist tmp.sql del /Q tmp.sql

:fine
pause
@echo on
rem --------------------------------------------------------------
