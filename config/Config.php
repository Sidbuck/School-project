<?php
class Config {
    /**
     * Fejlesztoi mod.
     *   true  -> a regisztracios megerosito link a kepernyon is megjelenik,
     *            es a mail() altal kuldott levelek a data/mail_outbox.log allomanyba
     *            kerulnek (akkor is, ha a mail() egyebkent mukodik).
     *   false -> csak az igazi e-mail kuldes szamit.
     */
    public static bool $devMode = true;

    /** A megerosito e-mailek felado cime es neve. */
    public static string $mailFrom     = 'no-reply@school.local';
    public static string $mailFromName = 'School rendszer';

    /** Az alkalmazas neve (e-mail targyban es felhasznaloi felulet cimsoraban). */
    public static string $appName = 'School';

    /**
     * Alap URL a megerosito linkhez.
     * Ures string eseten automatikusan kepzodik a kerelem alapjan.
     */
    public static string $appUrl = '';

    /** A regisztracios token ervenyessegi ideje masodpercben (24 ora). */
    public static int $verifyTokenTtl = 86400;

    /** Az alapertelmezett admin felhasznalo, amit az Install.php felvesz. */
    public static string $defaultAdminEmail    = 'admin@school.local';
    public static string $defaultAdminName     = 'Rendszergazda';
    public static string $defaultAdminPassword = 'admin123';
}
