<?php
# setup.php	the setup routine for the module
#
# Created	2015/03/04 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
# Updated	2019/11/23 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
#
# Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
# device, this software is licensed under the Cliquesoft Public License (CPLv2)
# as found on the Cliquesoft website at www.cliquesoft.org.
#
# This program is distributed in the hope that it will be useful, but WITHOUT
# ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
# FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




# Constant Definitions
define("SCRIPT",'setup.php');			# the name of this script (for tracing bugs and automated messages)
define("MODULE",'tracker');			# the name of this module; NOTE: MUST be the same in all php files in this MODULE

# Variable Definitions
$PROJECT='tracker';				# the name of this project	NOTE: this MUST be a variable value due to this being called from wrapper install scripts such as webfice.com
$_ = gmdate("Y-m-d H:i:s",time());		# format the dates in UTC so all the times will be "in the same timezone" (also see http://php.net/manual/en/function.gmdate.php)

# Function Declarations
function writeEnvars_Tracker() {
# the function to write the configuration of this project
	global $gbl_errs,$gbl_info,$gbl_nameCrackers,$gbl_emailCrackers,$gbl_nameHackers,$gbl_emailHackers,$gbl_nameNoReply,$gbl_emailNoReply,$gbl_uriContact,$gbl_uriProject,$gbl_uriPPV,$TIMEOUT,$HOSTED,$DBHOST,$DBNAME,$DBUNRO,$DBUNRW,$DBPWRO,$DBPWRW,$CAPTCHAS,$TABLE,$PROJECT;

	// if the file does NOT already exist (e.g. this project isn't getting added to an existing project), then create the config.php, config.tracker.php, and config.js files
	if (! file_exists("../../sqlaccess")) {
		$gbl_errs['error'] = "The 'sqlaccess' config file can not be created.";
		$gbl_info['command'] = "fopen('../../sqlaccess', 'w')";
		$gbl_info['values'] = '';

		$fh = fopen('../../sqlaccess', 'w');
		fwrite($fh, "<?php\n");
		fwrite($fh, "# sqlaccess	the credentials to make a SQL server connection\n");
		fwrite($fh, "# Created	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n");
		fwrite($fh, "# Updated	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n\n");
		fwrite($fh, "# Global Directory Definitions\n");
		fwrite($fh, "define('DBHOST','".$DBHOST."');\n");
		fwrite($fh, "define('DBNAME','".$DBNAME."');\n");
		fwrite($fh, "define('DBUNRO','".$DBUNRO."');\n");
		fwrite($fh, "define('DBUNRW','".$DBUNRW."');\n");
		fwrite($fh, "define('DBPWRO','".$DBPWRO."');\n");
		fwrite($fh, "define('DBPWRW','".$DBPWRW."');\n");
		fwrite($fh, "?>\n");
		fclose($fh);
	}

	// if the file does NOT already exist (e.g. this project isn't getting added to an existing project), then create the config.php, config.tracker.php, and config.js files
	if (! file_exists("../data/config.php")) {
		$gbl_errs['error'] = "The 'config.php' config file can not be created.";
		$gbl_info['command'] = "fopen('../data/config.php', 'w')";
		$gbl_info['values'] = '';

		$fh = fopen('../data/config.php', 'w');
		fwrite($fh, "<?php\n");
		fwrite($fh, "# config.php	the global definitions used by all projects distributed by Cliquesoft.org\n");
		fwrite($fh, "# Created	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n");
		fwrite($fh, "# Updated	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n\n");
		fwrite($fh, "# Global Constant Definitions\n");
		fwrite($fh, "define('PROJECT','".$PROJECT."');\n");
		fwrite($fh, "define('TIMEOUT',".$TIMEOUT.");\n");
		fwrite($fh, "define('CAPTCHAS',".$CAPTCHAS.");\n");
		fwrite($fh, "define('HOSTED',".$HOSTED.");\n\n");
		fwrite($fh, "# Global Directory Definitions\n");
		fwrite($fh, "\$gbl_dirCron='../data/_cron';\n");
		fwrite($fh, "\$gbl_dirData='../data';\n");
		fwrite($fh, "\$gbl_dirLogs='../data/_logs';\n");
		fwrite($fh, "\$gbl_dirMail='../data/_mail';\n");
		fwrite($fh, "\$gbl_dirTemp='../temp';\n");
		fwrite($fh, "\$gbl_dirVerify='../data/_verify';\n\n");
		fwrite($fh, "# Global Log Definitions\n");
		fwrite($fh, "\$gbl_logEmail='email.log';\n");
		fwrite($fh, "\$gbl_logScript=SCRIPT.'.log';\n");
		fwrite($fh, "\$gbl_logModule=MODULE.'.log';\n");
		fwrite($fh, "\$gbl_logProject=PROJECT.'.log';\n\n");
		fwrite($fh, "# Global URI Definitions\n");
		fwrite($fh, "\$gbl_uriPPV='".$gbl_uriPPV."';\n");
		fwrite($fh, "\$gbl_uriContact='".$gbl_uriContact."';\n");
		fwrite($fh, "\$gbl_uriProject='".$gbl_uriProject."';\n\n");
		fwrite($fh, "# Global Mail Definitions\n");
		fwrite($fh, "\$gbl_nameNoReply=\"".$gbl_nameNoReply."\";\n");
		fwrite($fh, "\$gbl_nameHackers=\"".$gbl_nameHackers."\";\n");
		fwrite($fh, "\$gbl_nameCrackers=\"".$gbl_nameCrackers."\";\n");
		fwrite($fh, "\$gbl_emailNoReply='".$gbl_emailNoReply."';\n");
		fwrite($fh, "\$gbl_emailHackers='".$gbl_emailHackers."';\n");
		fwrite($fh, "\$gbl_emailCrackers='".$gbl_emailCrackers."';\n\n");
		fwrite($fh, "# Global Failure Definitions\n");
		fwrite($fh, "\$gbl_intFailedAuth=5;\n");
		fwrite($fh, "\$gbl_intFailedCaptcha=5;\n\n");
		fwrite($fh, "# Global System Variables\n");
		fwrite($fh, "\$gbl_intMaintenance=0;\n");
		fwrite($fh, "\$gbl_strMaintenance='2:30pm EST - down for 30 min';\n");
		fwrite($fh, "\$gbl_debug=0;\n");
		fwrite($fh, "\$gbl_errs=array();\n");
		fwrite($fh, "\$gbl_info=array();\n");
		fwrite($fh, "\$gbl_fail=array();\n");
		fwrite($fh, "\$gbl_succ=array();\n");
		fwrite($fh, "\$gbl_warn=array();\n");
		fwrite($fh, "\$gbl_user=array();\n");
		fwrite($fh, "\$gbl_null=array();\n");
		fwrite($fh, "\$linkDB;\n");
		fwrite($fh, "?>\n");
		fclose($fh);
	}

	// if the file does NOT already exist (e.g. this project isn't getting added to an existing project), then create the config.php, config.tracker.php, and config.js files
	if (! file_exists("../data/config.js")) {
		$gbl_errs['error'] = "The 'config.js' config file can not be created.";
		$gbl_info['command'] = "fopen('../data/config.js', 'w')";
		$gbl_info['values'] = '';

		$fh = fopen('../data/config.js', 'w');
		fwrite($fh, "// envars.js	the global definitions used by all projects distributed by Cliquesoft.org\n");
		fwrite($fh, "// Created	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n");
		fwrite($fh, "// Updated	".date('Y-m-d')." by ".SCRIPT." (support@cliquesoft.org)\n\n");
		fwrite($fh, "// Global Declarations\n\n");
		fwrite($fh, "var gbl_nameUser=(getCookie('username') == undefined) ? 'guest' : getCookie('username');\n\n");
		fwrite($fh, "var gbl_uriContact='".$gbl_uriContact."';\n");
		fwrite($fh, "var gbl_uriProject='".$gbl_uriProject."';\n\n");
		fwrite($fh, "var gbl_uriPaypal='".$gbl_uriPPV."';\n\n");
		fwrite($fh, "var gbl_PID=0;\n\n\n\n\n");
		fwrite($fh, "// Module Declarations\n\n");
		fwrite($fh, "var CAPTCHAS=".$CAPTCHAS.";\n");
		if ($TABLE == '') { fwrite($fh, "var MAPPED=false;\n"); } else { fwrite($fh, "var MAPPED=true;\n"); }
		fwrite($fh, "var HOSTED=".$HOSTED.";\n");
		fclose($fh);
	}
}


function writeConfig_Tracker() {
# the function to write the configuration of this project
	global $gbl_errs,$gbl_info,$gbl_nameHackers,$gbl_emailHackers,$gbl_nameNoReply,$gbl_emailNoReply,$gbl_uriContact,$gbl_uriProject,$DBHOST,$DBNAME,$DBUNRW,$TERMS,$WIKI,$ANON,$PREFIX,$TABLE,$FIRST,$LAST,$ALIAS,$USERNAME,$EMAIL,$UID,$SES;

	// if the file does NOT already exist (e.g. this project isn't getting added to an existing project), then create the envars.php, tracker.envars.php, and envars.js files
	if (! file_exists("../data/config.".strtolower(MODULE).".php")) {
		$gbl_errs['error'] = "The 'config.".strtolower(MODULE).".php' config file can not be created.";
		$gbl_info['command'] = "fopen('../data/config.".strtolower(MODULE).".php', 'w')";
		$gbl_info['values'] = '';

		$fh = fopen('../data/config.'.strtolower(MODULE).'.php', 'w');
		fwrite($fh, "<?php\n");
		fwrite($fh, "# config.".strtolower(MODULE).".php	this file contains the system config for the project\n\n");
		fwrite($fh, "define('TERMS','".$TERMS."');\n");
		fwrite($fh, "define('WIKI','".$WIKI."');\n");
		fwrite($fh, "define('ANONYMOUS',".$ANON.");\n\n");
		fwrite($fh, "define('PREFIX','".$PREFIX."');\n");
		fwrite($fh, "define('USERS','".$TABLE."');\n\n");
		fwrite($fh, "define('FIRST','".$FIRST."');\n");
		fwrite($fh, "define('LAST','".$LAST."');\n");
		fwrite($fh, "define('ALIAS','".$ALIAS."');\n");
		fwrite($fh, "define('USERNAME','".$USERNAME."');\n");
		fwrite($fh, "define('EMAIL','".$EMAIL."');\n");
		fwrite($fh, "define('UID','".$UID."');\n");
		fwrite($fh, "define('SES','".$SES."');\n");
		fwrite($fh, "?>\n");
		fclose($fh);
	}
}


function setupProject_Tracker($Password = 'admin') {
# the function to setup the project via DB i/o and file copying
	global $_,$gbl_errs,$gbl_info,$gbl_nameHackers,$gbl_emailHackers,$gbl_nameNoReply,$gbl_emailNoReply,$gbl_uriContact,$gbl_uriProject,$PREFIX,$TABLE,$DBHOST,$DBNAME,$DBUNRW,$linkDB;

	// check if the database tables already exist in the DB or create them if not!
	if ($TABLE == "") {										# if the native users account table is required, then create it (if it doesn't already exist from a prior install)!
		$gbl_errs['error'] = "The 'Accounts' table can not be added to the database.";		# https://stackoverflow.com/questions/28756236/php-and-mysqli-check-to-see-if-the-table-exists-and-if-it-doesnt-create-it
		$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Accounts (
			id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
			sid VARCHAR(255),
			admin TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',
			disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '1',
			attempts TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',
			status VARCHAR(16) NOT NULL DEFAULT 'verfying',
			pes VARCHAR(128) NOT NULL,
			alias VARCHAR(32),
			username VARCHAR(32) NOT NULL,
			password VARCHAR(255) NOT NULL,
			email VARCHAR(128) NOT NULL,
			first VARCHAR(24) NOT NULL,
			last VARCHAR(128),
			country VARCHAR(3),
			state VARCHAR(3),
			city VARCHAR(64),

			notify TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

			question1 VARCHAR(64) NOT NULL,
			question2 VARCHAR(64) NOT NULL,
			question3 VARCHAR(64) NOT NULL,
			answer1 VARCHAR(128) NOT NULL,
			answer2 VARCHAR(128) NOT NULL,
			answer3 VARCHAR(128) NOT NULL,
			created DATETIME NOT NULL,
			updated DATETIME NOT NULL,
			login DATETIME NOT NULL,
			logout DATETIME NOT NULL,
			notes TEXT,

			UNIQUE (username,email)
		)";
		$gbl_info['values'] = '';
		$stmt = $linkDB->query($gbl_info['command']);
		if ($stmt === FALSE) { return false; }
	}


	$gbl_errs['error'] = "The 'Affected' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Affected (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		iid BIGINT NOT NULL,
		description VARCHAR(128) NOT NULL,
		creator BIGINT NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Discussion' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Discussion (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		iid BIGINT NOT NULL,
		message TEXT NOT NULL,
		creator BIGINT NOT NULL,
		created DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Engineering' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Engineering (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		iid BIGINT NOT NULL,
		message TEXT NOT NULL,
		creator BIGINT NOT NULL,
		created DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Extensions' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Extensions (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		pid BIGINT NOT NULL,
		name VARCHAR(128) NOT NULL,
		created DATETIME NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Follow' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Follow (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		issue BIGINT NOT NULL,
		account BIGINT NOT NULL,
		created DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'History' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."History (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,

		iid BIGINT NOT NULL,
		category VARCHAR(128) NOT NULL,
		old VARCHAR(128) NOT NULL,
		new VARCHAR(128) NOT NULL,
		creator BIGINT NOT NULL,
		created DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Issues' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Issues (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',
		title VARCHAR(128) NOT NULL,
		did BIGINT NOT NULL DEFAULT '0',
		tid BIGINT NOT NULL DEFAULT '0',

		pid BIGINT NOT NULL,
		pv VARCHAR(16),
		eid BIGINT,
		ev VARCHAR(16),

		device VARCHAR(128),
		os VARCHAR(24),
		oe VARCHAR(16),
		ov VARCHAR(16),
		kv VARCHAR(16),

		type VARCHAR(16),
		status VARCHAR(16),
		severity VARCHAR(16),
		assigned BIGINT,

		creator BIGINT NOT NULL,
		created DATETIME NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Projects' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Projects (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		name VARCHAR(128) NOT NULL,
		created DATETIME NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'References' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."References (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		iid BIGINT NOT NULL,
		description VARCHAR(128) NOT NULL,
		uri VARCHAR(128),
		creator BIGINT NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }


	$gbl_errs['error'] = "The 'Resolution' table can not be added to the database.";
	$gbl_info['command'] = "CREATE TABLE IF NOT EXISTS ".$PREFIX."Resolution (
		id BIGINT PRIMARY KEY NOT NULL AUTO_INCREMENT UNIQUE,
		disabled TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',

		iid BIGINT NOT NULL,
		summary TEXT NOT NULL,
		cause TEXT NOT NULL,
		resolution TEXT NOT NULL,
		workaround TEXT NOT NULL,
		creator BIGINT NOT NULL,
		created DATETIME NOT NULL,
		updater BIGINT NOT NULL,
		updated DATETIME NOT NULL
	)";
	$gbl_info['values'] = '';
	$stmt = $linkDB->query($gbl_info['command']);
	if ($stmt === FALSE) { return false; }




	// if the 'Accounts' table was NOT mapped to another software, then create the default 'admin' account
	if ($TABLE == "") {
		$gbl_errs['error'] = "The default administrator acount can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Accounts WHERE username='admin' LIMIT 1";
		$gbl_info['values'] = '';
		$stmt = $linkDB->query($gbl_info['command']);
		if ($stmt->num_rows < 1) {			// if the default 'admin' account is not already created, then...
			// create the 'denaccess' file
			if (! file_exists("../../denaccess")) {
				$den = Cipher::create_encryption_key();

				$gbl_errs['error'] = "The encryption/decryption file can not be opened.";
				$gbl_info['command'] = "fopen(\"../../denaccess\", 'w')";
				$gbl_info['values'] = '';
				$fh = fopen("../../denaccess", 'w');
				fwrite($fh, $den."\n");
				fclose($fh);
			}

			// create the 'pes' value
			$salt = file_get_contents('../../denaccess');
			$pes = Cipher::create_encryption_key();
			$encPES = Cipher::encrypt($pes, $salt);

			// this section deals with the encryption of the users password
			$hash = md5($Password);				// hash the password and store that value, not the actual password!!!	https://stackoverflow.com/questions/9262109/simplest-two-way-encryption-using-php
			$encrypted = Cipher::encrypt($hash, $pes);	// create the default password string for the DB - 'admin'		NOTE: this is defined as a default value for the function above

			$gbl_errs['error'] = "The default 'admin' account can not be added to the database.";
			$gbl_info['command'] = "INSERT INTO ".$PREFIX."Accounts (sid,admin,disabled,attempts,status,pes,alias,username,password,email,first,last,country,state,city,notify,question1,question2,question3,answer1,answer2,answer3,created,updated,login,logout,notes) VALUES (NULL,'1','0','0','active','".$encPES."','admin','admin','".$encrypted."','".$gbl_emailNoReply."','administrator',NULL,NULL,NULL,NULL,'0',\"What is the SQL server URI used for this software?\",\"What is the SQL database name used for this software?\",\"What is the SQL server username (read/write) used for this software\",\"".Cipher::encrypt($DBHOST, $pes)."\",\"".Cipher::encrypt($DBNAME, $pes)."\",\"".Cipher::encrypt($DBUNRW, $pes)."\",'".$_."','".$_."','".$_."','".$_."','')";
			$gbl_info['values'] = '';
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->execute();
		}
	//} else {
	//	Otherwise the user has configured to use the mapped user accounts table.
	//	Since we don't know how the passwords are being protected, we will have
	//	to rely on an existing 'admin' account to already be setup.
	}

	// now create the neccessary 'home' directory structure for the 'admin' account
	if (! file_exists('../home/admin')) {
		$gbl_errs['error'] = "The 'admin' home directory can not be created.";
		$gbl_info['command'] = "mkdir('../home/admin', 0775, true)";
		$gbl_info['values'] = '';

		mkdir('../home/admin', 0775, true);
		symlink('../../imgs/default', '../home/admin/imgs');
		symlink('../../look/default', '../home/admin/look');
	}
}




# EXIT IF APPROPRIATE	this triggers when this script is called like '. ../setup.php' from within another script (e.g. webfice.com) so that the above functions are accessible within it, but the below code isn't executed that's specific to the script
$included_files = get_included_files();
if ($included_files[0] != __FILE__) { return; }	# NOTE: no wrapper script should use code below this point!!!!




# Module Requirements				  NOTE: MUST come below Module Constant Definitions
require_once('_mimemail.php');
require_once('_global.php');

# Start or resume the PHP session		  NOTE: gains access to $_SESSION variables in this script
session_start();




if (php_sapi_name() == 'cli' || empty($_SERVER['REMOTE_ADDR'])) {		# if this script was called from the cli (by the install.php script), then...	http://stackoverflow.com/questions/190759/can-php-detect-if-its-run-from-a-cron-job-or-from-the-command-line
	parse_str(implode('&', array_slice($argv, 1)), $_POST);			#   convert CLI passed parameters into the $_POST array for normal processing	http://php.net/manual/en/features.commandline.php#108883

	# add these constants to prevent errors/warnings with php
	$_SERVER['REMOTE_ADDR'] = 'cli';
	$_SERVER['HTTP_REFERER'] = '';
} else {									# otherwise, this was called via the webpage GUI so...
	header('Content-Type: text/xml; charset=utf-8');
	echo "<?xml version='1.0' encoding='UTF-8'?>\n\n";
}

# add these values so all errors can be conveyed via email
$gbl_info['email'] = $_POST['txtHackersEmail'];
$gbl_info['admin'] = $_POST['txtHackersName'];

$gbl_dirLogs = '.';
$gbl_logEmail = 'install.log';
$gbl_uriContact = 'cliquesoft.org';
$gbl_nameNoReply=$_POST['txtNoReplyName'];
$gbl_emailNoReply=$_POST['txtNoReplyEmail'];
$gbl_errs=array();
$linkDB;


if ($_POST['action'] == 'install' && $_POST['target'] == 'software') {
	// define all the variables used to create the below 'config' files
	$TIMEOUT = 0;

	$DBHOST = $_POST['txtAppSQLHost'];
	$DBNAME = $_POST['txtAppSQLName'];
	$DBUNRO = $_POST['txtAppSQLUserRO'];
	$DBPWRO = $_POST['txtAppSQLPassRO'];
	$DBUNRW = $_POST['txtAppSQLUserRW'];
	$DBPWRW = $_POST['txtAppSQLPassRW'];
	$TERMS = $_POST['txtTermsURI'];
	$WIKI = $_POST['txtWikiURI'];
	$ANON = $_POST['cmbAnonIssues'];
	$CAPTCHAS = $_POST['cmbCaptchas'];
	$HOSTED = $_POST['cmbHosted'];
	$PREFIX = $_POST['txtAppSQLPrefix'];
	$TABLE = $_POST['txtAppSQLTable'];
	$FIRST = $_POST['txtAppSQLFirst'];
	$LAST = $_POST['txtAppSQLLast'];
	$ALIAS = $_POST['txtAppSQLAlias'];
	$USERNAME = $_POST['txtAppSQLUsername'];
	$EMAIL = $_POST['txtAppSQLEmail'];
	$UID = $_POST['txtAppSQLUID'];
	$SES = $_POST['txtAppSQLSID'];

	$gbl_uriPPV='https://www.paypal.com/cgi-bin/webscr';
	if ($HOSTED == 'true')
		{ $gbl_uriProject=substr($_SERVER['HTTP_REFERER'], 0, strrpos($_SERVER['HTTP_REFERER'],"/")).'/'; }		// removes the trailing portion from the URI (e.g. /default.php?p=tracker.setup.html)
	else
		{ $gbl_uriProject=''; }
	$gbl_uriContact=substr($_POST['txtNoReplyEmail'], strpos($_POST['txtNoReplyEmail'], '@')+1);				// store the domain portion of the 'No Reply' email address as the contact domain

	$gbl_nameNoReply=$_POST['txtNoReplyName'];
	$gbl_nameHackers=$_POST['txtHackersName'];
	$gbl_nameCrackers=$_POST['txtCrackersName'];
	$gbl_emailNoReply=$_POST['txtNoReplyEmail'];
	$gbl_emailHackers=$_POST['txtHackersEmail'];
	$gbl_emailCrackers=$_POST['txtCrackersEmail'];

	// write the various configurations to file and then read them in for standard operation
	writeEnvars_Tracker();
	writeConfig_Tracker();

	require_once('../../sqlaccess');
	require_once('../data/config.php');
	if (file_exists('../data/config.'.strtolower(MODULE).'.php')) { require_once('../data/config.'.strtolower(MODULE).'.php'); }


	// connect to the DB now that we need to interact with it!			WARNING: this was put above everything else so that if we can't connect to the server and DB, then we won't have written bad envars files below!
	connect2DB($DBHOST,$DBNAME,$DBUNRW,$DBPWRW);

	// setup the DB and install the project files
	setupProject_Tracker();


	if ($HOSTED == 'true')
		{ sendMail($gbl_emailHackers,$gbl_nameHackers,$gbl_emailNoReply,$gbl_nameNoReply,'Your software is ready!',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."home/guest/imgs/tracker.email_info.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".MODULE."</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Your software is ready!</h2><br />\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nCongrats!<br />\n<br />\nFirst we would like to welcome you to ".$gbl_uriContact." and congratulate you on your first step at making the jobs of your staff members easier. You now have access to the most advanced business management software on the market! Below we will include your account information as well as the various ways to contact our parent company for any support you may require along the way. If your unique website address given below is too difficult to remember, feel free to use <a href='https://services.".$gbl_uriContact."'>services.".$gbl_uriContact."</a> to quickly navigate to your individual hosted service.<br />\n<br />\n<br />\nUsername: admin<br />\nPassword: admin<br />\nWebsite: <a href='".$gbl_uriProject."'>".$gbl_uriProject."</a><br />\n<br />\n<br />\nCliquesoft Support:<br />\nHours: Mon - Fri | 8am - 5pm EST<br />\nPhone: 407-770-1776<br />\nEmail: support@cliquesoft.org<br />\nForums: <a href='https://forums.cliquesoft.org'>https://forums.cliquesoft.org</a><br />\nWebsite: <a href='https://www.cliquesoft.org'>https://www.cliquesoft.org</a><br />\n\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n<table>\n</body>\n</html>"); }
	echo "<s><data URI='".$gbl_uriProject."' hosted='".$HOSTED."' /></s>";


} else {					// otherwise, we need to indicate that an invalid request was made
	require_once('../data/config.php');	// so that the below variables have correct values

	echo "<f><msg>An invalid request has occurred, our staff has been notified.</msg></f>";
	sendMail($gbl_emailCrackers,$gbl_nameCrackers,$gbl_emailNoReply,$gbl_nameNoReply,'*** Possible Cracking Attempt ***',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."home/guest/imgs/email_error.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>$gbl_nameProject</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Possible Cracking Attempt</h2>\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nTeam,<br />\n<br />\nWe might have had a possible cracking attempt made on ".$_." due to someone attempting to pass an invalid values for the form submission.  The call was made from ".$_SERVER['REMOTE_ADDR']." while trying to interact with one of our server-side scripts.  All relevant information has been included below, so please investigate this issue immediately!<br />\n<br />\n<br />\nProject: ".PROJECT."<br />\nModule: ".$MODULE."<br />\nScript: ".SCRIPT."<br />\n<br />\nOur Error: An invalid set of values has been sent to the script.<br />\n<br />\nVar Dump:<br />\n".print_r($_GET, true)."<br />\n".print_r($_POST, true)."<br />\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n<table>\n</body>\n</html>");


}
?>
