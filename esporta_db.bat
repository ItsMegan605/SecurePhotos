@echo off
rem --------------------------------------------------------------
rem Esporta la sola struttura di secure_photos_db (nessun dato),
rem compresi gli eventi pianificati (es. pulizia della tabella access),
rem e aggiunge un utente predefinito per ogni ruolo.
rem Usa percorsi assoluti: si puo' lanciare da qualsiasi cartella.
rem --------------------------------------------------------------

set "nomedb=secure_photos_db"
set "hash=$argon2id$v=19$m=65536,t=4,p=1$aFVEbXlENnpDUDM1cVZTcw$VE7C9cSB5FMWsas3CX39A//2uv56L6xwTn4YzprNKM0"

rem Percorsi assoluti
set "mysqldump=C:\pweb\tools\XAMPP\mysql\bin\mysqldump.exe"
set "cartella=C:\pweb\tools\XAMPP\www"
set "tmpfile=%cartella%\tmp.sql"
set "outfile=%cartella%\%nomedb%.sql"

rem Valori della colonna `role`: devono coincidere con quelli usati dal codice
set "ruolo_normale=NORMAL"
set "ruolo_premium=PRIVILEGED"
set "ruolo_admin=ADMIN"

rem --------------------------------------------------------------

echo esportazione del database '%nomedb%' in corso...
echo premere il tasto invio alla richiesta della password di root
"%mysqldump%" -u root -p --no-data --events --default-character-set=utf8mb4 --result-file="%tmpfile%" %nomedb%
if errorlevel 1 goto errore

rem Sostituisce il charset armscii8 e toglie i contatori AUTO_INCREMENT
powershell -NoProfile -Command "$t = [IO.File]::ReadAllText('%tmpfile%'); $t = $t -replace 'armscii8','utf8mb4' -replace 'character_set_client = utf8\b','character_set_client = utf8mb4' -replace ' AUTO_INCREMENT=\d+',''; [IO.File]::WriteAllText('%tmpfile%', $t)"
if errorlevel 1 goto errore

> "%outfile%" echo DROP DATABASE if exists %nomedb%;
>> "%outfile%" echo CREATE DATABASE %nomedb% DEFAULT CHARACTER SET utf8mb4;
>> "%outfile%" echo USE %nomedb%;
type "%tmpfile%" >> "%outfile%"

>> "%outfile%" echo.
>> "%outfile%" echo -- Utenti predefiniti
>> "%outfile%" echo INSERT INTO `users` (`username`, `password`, `email`, `role`) VALUES
>> "%outfile%" echo ('Normal', '%hash%', 'normal@normal.it', '%ruolo_normale%'),
>> "%outfile%" echo ('Privileged', '%hash%', 'privileged@privileged.it', '%ruolo_premium%'),
>> "%outfile%" echo ('Admin', '%hash%', 'admin@admin.it', '%ruolo_admin%');

del /Q "%tmpfile%"
echo ...esportazione terminata: %outfile%
goto fine

:errore
echo ERRORE: esportazione non riuscita, %outfile% non e' stato modificato.
if exist "%tmpfile%" del /Q "%tmpfile%"

:fine
pause
@echo on
rem --------------------------------------------------------------
