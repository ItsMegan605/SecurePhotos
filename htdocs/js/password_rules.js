"use strict";

const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;
const PASSWORD_HINT = "8-32 characters, with at least one lowercase letter, one uppercase letter, one digit and one symbol among @$!%*?&.#_-";

const MIN_FRAGMENT = 4; // the password can't contain a substring of minimum this size from the email or username

function containsFragment(passwordValue, identifier) {

    // comparison is case insensitive
    const pwd = passwordValue.toLowerCase();
    const id = identifier.toLowerCase();

    // check if a substring of exactly MIN_FRAGMENT is conained in the password.
    // if a longer one is present, a substring with length MIN_FRAGRMENT is also present.
    for (let i = 0; i + MIN_FRAGMENT <= id.length; i++) {
        if (pwd.includes(id.substring(i, i + MIN_FRAGMENT)))
            return true;
    }
    return false;
}

function passwordContainsIdentifier(passwordValue, usernameValue, emailValue) {
    // for the email, only the part before the '@' is compared. the domain gives no information
    return containsFragment(passwordValue, usernameValue) || containsFragment(passwordValue, emailValue.split("@")[0]);
}
