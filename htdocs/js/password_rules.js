"use strict";

// Regole sulle password condivise da index.js e change_password.js.
// Devono restare uguali a quelle di validity_checks.php: il server ricontrolla comunque tutto.

const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;
const PASSWORD_HINT = "8-32 characters, with at least one lowercase letter, one uppercase letter, one digit and one symbol among @$!%*?&.#_-";

// lunghezza minima della sottostringa di username/email vietata nella password
const MIN_FRAGMENT = 4;

// true se la password contiene almeno MIN_FRAGMENT caratteri consecutivi di identifier.
// Il confronto non distingue maiuscole/minuscole.
function containsFragment(passwordValue, identifier) {
    const pwd = passwordValue.toLowerCase();
    const id = identifier.toLowerCase();

    // basta controllare le finestre di lunghezza esattamente MIN_FRAGMENT:
    // se una sottostringa più lunga è contenuta, lo è anche ognuna delle sue sottostringhe da 4
    for (let i = 0; i + MIN_FRAGMENT <= id.length; i++) {
        if (pwd.includes(id.substring(i, i + MIN_FRAGMENT)))
            return true;
    }
    return false;
}

// Dell'email si considera solo la parte prima della @: il dominio (es. gmail.com) non identifica l'utente
function passwordContainsIdentifier(passwordValue, usernameValue, emailValue) {
    return containsFragment(passwordValue, usernameValue)
        || containsFragment(passwordValue, emailValue.split("@")[0]);
}
