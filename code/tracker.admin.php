<?php
# admin.php	provides the relevant page IO
#
# Created	2013/05/28 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
# Updated	2019/10/15 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
#
# Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
# device, this software is licensed under the Cliquesoft Public License (CPLv2)
# as found on the Cliquesoft website at www.cliquesoft.org.
#
# This program is distributed in the hope that it will be useful, but WITHOUT
# ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
# FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.


# Constant Definitions
define("MODULE",'tracker');					# the name of this module; NOTE: MUST be the same in all php files in this MODULE
define("SCRIPT",basename($_SERVER['SCRIPT_NAME']));		# the name of this script (for tracing bugs and automated messages)

# Module Requirements						  NOTE: MUST come below Module Constant Definitions
require_once('../../sqlaccess');
require_once('../data/config.php');
if (file_exists('../data/config.'.strtolower(MODULE).'.php')) { require_once('../data/config.'.strtolower(MODULE).'.php'); }
require_once('_mimemail.php');
require_once('_global.php');

# Start or resume the PHP session				  NOTE: gains access to $_SESSION variables in this script
session_start();




// format the dates in UTC
$_ = gmdate("Y-m-d H:i:s",time());				# used this mannor so all the times will be the exact same (also see http://php.net/manual/en/function.gmdate.php)




if (isset($_GET['action'])) {
	if ($_GET['action'] == 'init' && $_GET['target'] == 'screen') {		# INITIALIZE THE SCREEN CONTENTS
		header('Content-Type: text/html; charset=utf-8');

		# validate all submitted data
		if (! validate($_GET['username'],32,'[^a-zA-Z0-9_\-]','h')) { exit(); }

		// if we've made it down here then the module can be accessed by this account
		if (! @file_exists("../home/".$_GET['username']."/look/tracker.admin.html")) {
			echo "<div class='fail'>The screen contents you are requesting do NOT exist, please contact your network administrator or IT technician for assistence.</div>";
		} else {
			$page = @fopen("../home/".$_GET['username']."/look/tracker.admin.html", "r");
			while ($LINE = fgets($page)) {
				# snippets for dynamic content using shell-style-variables in the .html file
				if (strpos($LINE, '${UN}') !== false) { $LINE = str_replace('${UN}', $user, $LINE); }
				echo "$LINE";
			}
		}
		exit();
	}
}




header('Content-Type: text/xml; charset=utf-8');
echo "<?xml version='1.0' encoding='UTF-8'?>\n";




if (USERS == '') {								# IF we need to access the native Tracker DB table, then...
	if ($_POST['action'] == 'init') { $perm='ro'; } else { $perm='rw'; }
	if (! loadUser(TIMEOUT,'gbl_user',$perm,'*',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'],"\$gbl_user['admin']<1","Your account does not have sufficient priviledges to load these settings.")) { exit(); }

	# decrypt the account information
	$salt = file_get_contents('../../denaccess');				# decrypt the users 'personal encryption string' (pes)
	$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);		# use the 'pes' to decrypt the users account fields
	if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

	# define general info for any error generated below
	$gbl_info['name']=$gbl_user['first'].' '.$gbl_user['last'];
	$gbl_info['contact']=$gbl_user['email'];
	$gbl_info['other']='[username] '.$gbl_user['username'];
} else {
	if ($_POST['action'] == 'init') { $perm='ro'; } else { $perm='rw'; }
	if (! loadUser(TIMEOUT,'gbl_user',$perm,'*',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'],"\$gbl_user['admin']<1","Your account does not have sufficient priviledges to load these settings.")) { exit(); }

	# define general info for any error generated below
	$gbl_info['name']=$gbl_user[FIRST].' '.$gbl_user[LAST];
	$gbl_info['contact']=$gbl_user[EMAIL];
	$gbl_info['other']='[username] '.$gbl_user[USERNAME];
}


if ($_POST['action'] == 'init') {						# INITIALIZING various screen segment
	if ($_POST['target'] == 'settings') {					# NOTE: we don't pass the password in the <server> tag!
		if (USERS == '') {						# IF we need to access the native Tracker DB table, then...
			# obtain the administrator user accounts
			$gbl_errs['error'] = "The administrator accounts can not be found in the database.";
			$gbl_info['command'] = "SELECT * FROM ".PREFIX."Accounts WHERE admin='1'";
			$gbl_info['values'] = 'None';
			$admins = $linkDB->query($gbl_info['command']);

		} else {							# OTHERWISE, we have mapped DB values, so pull the values from that table
			# obtain the administrator user accounts
			$gbl_errs['error'] = "The administrator accounts can not be found in the database.";
			$gbl_info['command'] = "SELECT * FROM ".PREFIX.USERS." WHERE admin='1'";
			$gbl_info['values'] = 'None';
			$admins = $linkDB->query($gbl_info['command']);
		}

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<settings>\n";
		echo "	   <general noreply=\"".$gbl_nameNoReply."|".$gbl_emailNoReply."\" hackers=\"".$gbl_nameHackers."|".$gbl_emailHackers."\" crackers=\"".$gbl_nameCrackers."|".$gbl_emailCrackers."\" terms='".TERMS."' wiki='".WIKI."' anonymous='".(ANONYMOUS ? 'true' : 'false')."' captchas='".(CAPTCHAS ? 'true' : 'false')."' hosted='".(HOSTED ? 'true' : 'false')."' />\n";
		echo "	   <server host='".DBHOST."' name='".DBNAME."' userRO='".DBUNRO."' userRW='".DBUNRW."' />\n";
		echo "	   <table prefix='".PREFIX."' name='".USERS."' />\n";
		echo "	   <mappings first='".FIRST."' last='".LAST."' alias='".ALIAS."' user='".USERNAME."' email='".EMAIL."' uid='".UID."' sid='".SES."' />\n";
		while ($admin = $admins->fetch_assoc()) { echo "	   <user uid='".$admin['id']."'>".$admin['username']."</user>\n"; }
		echo "	</settings>\n";
		echo "   </xml>\n";
		echo "</s>\n";

#	} else if ($_POST['target'] == 'projects') {				# SEE the tracker.php file for this code
	}
	exit();

#} else if ($_POST['action'] == 'load') {					# SEE the tracker.php file for this code	LOADING the associated extensions for the selected project




} else if ($_POST['action'] == 'save') {					# SAVING the software configuration
	if ($_POST['target'] == 'settings') {
		// edit the global envars.php file
		$lines = file('../data/config.php');						# read the file into an array
		$ev = fopen("../data/config.php", "w");
		foreach ($lines as $LINE) {							# iterate through each line looking for the SQL server settings
			if (strpos($LINE,'CAPTCHAS'))						# IF we need to adjust the database captchas
				{ fwrite($ev, "define('CAPTCHAS',".$_POST['cmbCaptchas'].");\n"); }

			else if (strpos($LINE,'$gbl_nameNoReply') !== false)			# OR the no reply name
				{ fwrite($ev, "\$gbl_nameNoReply='".$_POST['txtNoReplyName']."';\n"); }
			else if (strpos($LINE,'$gbl_nameHackers') !== false)			# OR the hackers name
				{ fwrite($ev, "\$gbl_nameHackers='".$_POST['txtHackersName']."';\n"); }
			else if (strpos($LINE,'$gbl_nameCrackers') !== false)			# OR the crackers name
				{ fwrite($ev, "\$gbl_nameCrackers='".$_POST['txtCrackersName']."';\n"); }
			else if (strpos($LINE,'$gbl_emailNoReply') !== false)			# OR the no reply email address
				{ fwrite($ev, "\$gbl_emailNoReply='".$_POST['txtNoReplyEmail']."';\n"); }
			else if (strpos($LINE,'$gbl_emailHackers') !== false)			# OR the hackers email address
				{ fwrite($ev, "\$gbl_emailHackers='".$_POST['txtHackersEmail']."';\n"); }
			else if (strpos($LINE,'$gbl_emailCrackers') !== false)			# OR the crackers email address
				{ fwrite($ev, "\$gbl_emailCrackers='".$_POST['txtCrackersEmail']."';\n"); }

			else							# OTHERWISE transpose the line
				{ fwrite($ev, $LINE); }
		}
		fclose($ev);

		// edit the specific Tracker envars file
		$ev = fopen("../data/tracker.config.php", 'w');
		if ($ev === false) {						# if we have an error opening the file, then...
			echo "<f><msg>There were errors saving the settings and the appropriate staff has been notified.</msg></f>";
			sendMail($gbl_emailHackers,$gbl_nameHackers,$gbl_emailNoReply,$gbl_nameNoReply,'*** File Open Error ***',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."/guest/imgs/email_error.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".PROJECT."</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>File Open Error</h2>\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nTeam,<br />\n<br />\nOne of our users was attempting to interact with our site, but encountered an error while trying to open the envars.php file to update its content.  Please investigate and correct this problem as soon as possible.  If the problem warrants contacting the end user, please do so as well by referencing their username (".$gbl_user['username'].").  [".SCRIPT."; action=save,target=settings]<br />\n<br />\nSincerely,<br />\n".PROJECT." Staff\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n<table>\n</body>\n</html>");
			exit();
		}
		fwrite($ev, "<?php\n");
		fwrite($ev, "# tracker.config.php	this file contains the system config for the project\n\n");
		fwrite($ev, "define('TERMS','".$_POST['txtTermsURI']."');\n");
		fwrite($ev, "define('WIKI','".$_POST['txtWikiURI']."');\n");
		fwrite($ev, "define('ANONYMOUS',".$_POST['cmbAnonIssues'].");\n\n");

		fwrite($ev, "define('PREFIX','".$_POST['txtAppSQLPrefix']."');\n");
		fwrite($ev, "define('USERS','".$_POST['txtAppSQLTable']."');\n\n");

		fwrite($ev, "define('FIRST','".$_POST['txtAppSQLFirst']."');\n");
		fwrite($ev, "define('LAST','".$_POST['txtAppSQLLast']."');\n");
		fwrite($ev, "define('ALIAS','".$_POST['txtAppSQLAlias']."');\n");
		fwrite($ev, "define('USERNAME','".$_POST['txtAppSQLUsername']."');\n");
		fwrite($ev, "define('EMAIL','".$_POST['txtAppSQLEmail']."');\n");
		fwrite($ev, "define('UID','".$_POST['txtAppSQLUID']."');\n");
		fwrite($ev, "define('SES','".$_POST['txtAppSQLSID']."');\n");
		fwrite($ev, "?>\n");
		fclose($ev);

		// edit the specific sqlaccess file
		$lines = file('../../sqlaccess');				# read the file into an array
		$ev = fopen("../../sqlaccess", 'w');
		foreach ($lines as $LINE) {					# iterate through each line looking for the SQL server settings
			if (strpos($LINE,'DBHOST') !== false)
				{ fwrite($ev, "define('DBHOST','".$_POST['txtAppSQLHost']."');\n"); }
			else if (strpos($LINE,'DBNAME') !== false)
				{ fwrite($ev, "define('DBNAME','".$_POST['txtAppSQLName']."');\n"); }
			else if (strpos($LINE,'DBUNRO') !== false)
				{ fwrite($ev, "define('DBUNRO',\"".$_POST['txtAppSQLUserRO']."\");\n"); }
			else if (strpos($LINE,'DBUNRW') !== false)
				{ fwrite($ev, "define('DBUNRW',\"".$_POST['txtAppSQLUserRW']."\");\n"); }
			else if (strpos($LINE,'DBPWRO') !== false && $_POST['txtAppSQLPassRO'] != '')
				{ fwrite($ev, "define('DBPWRO',\"".$_POST['txtAppSQLPassRO']."\");\n"); }
			else if (strpos($LINE,'DBPWRW') !== false && $_POST['txtAppSQLPassRW'] != '')
				{ fwrite($ev, "define('DBPWRW',\"".$_POST['txtAppSQLPassRW']."\");\n"); }
		}
		fclose($ev);

		// if the PREFIX was changed (and isn't blank), we need to update them in the DB...
		if ($_POST['txtAppSQLPrefix'] != PREFIX && $_POST['txtAppSQLPrefix'] != '') {
			if ($_POST['txtAppSQLTable'] == '') {			# if no name was given as the USERS name, then rename the USERS (otherwise we just use the USERS name - no renaming!)
				$gbl_errs['error'] = "The database tables prefix can not be updated.";
				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Accounts TO ".$_POST['txtAppSQLPrefix']."Accounts";
				$gbl_info['values'] = 'None';
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Projects TO ".$_POST['txtAppSQLPrefix']."Projects";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Extensions TO ".$_POST['txtAppSQLPrefix']."Extensions";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Issues TO ".$_POST['txtAppSQLPrefix']."Issues";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."History TO ".$_POST['txtAppSQLPrefix']."History";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Discussion TO ".$_POST['txtAppSQLPrefix']."Discussion";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Additional TO ".$_POST['txtAppSQLPrefix']."Additional";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Resolution TO ".$_POST['txtAppSQLPrefix']."Resolution";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Affected TO ".$_POST['txtAppSQLPrefix']."Affected";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."References TO ".$_POST['txtAppSQLPrefix']."References";
				$stmt = $linkDB->query($gbl_info['command']);

				$gbl_info['command'] = "RENAME TABLE ".PREFIX."Files TO ".$_POST['txtAppSQLPrefix']."Files";
				$stmt = $linkDB->query($gbl_info['command']);
			}
		}

		echo "<s><msg>The settings have been saved successfully!</msg></s>";
	}
	exit();




} else if ($_POST['action'] == 'add' || $_POST['action'] == 'new') {		# ADDING some type of value to the database
	if ($_POST['target'] == 'admin') {
		if (USERS != '') {						# WARNING: we do NOT manipulate accounts to non-native Tracker DB tables - this will be the responsibility of the wrapper project!
			echo "<f><msg>Adjustment of an account in a non-native ".PROJECT." database table is not allowed. Please use the administrative section of the parent project.</msg></f>";
			exit();
		}

		// check that the user account exists
		$gbl_errs['error'] = "The requested user account can not be found in the database.";
		$gbl_info['command'] = "SELECT id,admin FROM ".PREFIX."Accounts WHERE username=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['admin'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['admin']);
		$stmt->execute();
		$admins = $stmt->get_result();
		if ($admins->num_rows == 0) {
			echo "<f><msg>The username you entered does NOT exist, please check your spelling and try again.</msg></f>";
			exit();
		}
		$admin = $admins->fetch_assoc();
		if ($admin['admin'] == 1) {
			echo "<f><msg>The username you entered is already an admin.</msg></f>";
			exit();
		}

		// update the admin flag to equal 1 in the DB
		$gbl_errs['error'] = "The requested user account can not be updated in the database.";
		$gbl_info['command'] = "UPDATE ".PREFIX."Accounts SET admin='1',updated='".$_."' WHERE username=?";
		$gbl_info['values'] = '[s] '.$_POST['admin'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['admin']);
		$stmt->execute();

		echo "<s><msg>The account has been added as an admin successfully!</msg></s>";

	} else if ($_POST['target'] == 'project') {
		// check that a name was given for the project
		if ($_POST['project'] == '' || $_POST['project'] == 'null' || $_POST['project'] == 'NULL') {
			echo "<f><msg>You must provide a name for the project before adding it to the list.</msg></f>";
			exit();
		}

		// check that the project name does NOT currently exist in the DB
		$gbl_errs['error'] = "The requested project can not be found in the database.";
		$gbl_info['command'] = "SELECT id FROM ".PREFIX."Projects WHERE name=? AND disabled='0' LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['project'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['project']);
		$stmt->execute();
		$projects = $stmt->get_result();
		if ($projects->num_rows > 0) {
			echo "<f><msg>The project name you entered already exists in the database, please use a different name and try again.</msg></f>";
			exit();
		}

		// add the new project to the database
		$gbl_errs['error'] = "The requested project can not be updated in the database.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Projects (disabled,name,created,updated) VALUES ('0',?,'".$_."','".$_."')";
		$gbl_info['values'] = '[s] '.$_POST['project'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['project']);
		$stmt->execute();

		echo "<s><msg>The project has been added successfully!</msg><data uid='".$stmt->insert_id."'>".$_POST['project']."</data></s>";

	} else if ($_POST['target'] == 'extension') {
		// check that a parent project was passed
		if ($_POST['project'] == '' || $_POST['project'] == 'null' || $_POST['project'] == 'NULL' || ! is_numeric($_POST['project'])) {
			echo "<f><msg>You must provide a project to associate the extension with.</msg></f>";
			exit();
		}

		// check that a name was given for the extension
		if ($_POST['extension'] == '' || $_POST['extension'] == 'null' || $_POST['extension'] == 'NULL') {
			echo "<f><msg>You must provide a name for the extension before adding it to the list.</msg></f>";
			exit();
		}

		// check that the project name does NOT currently exist in the DB
		$gbl_errs['error'] = "The requested extension can not be found in the database.";
# UPDATED 2019/11/25 - so that two different projects can have the same extension name
#		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Extensions WHERE name=? LIMIT 1";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Extensions WHERE pid=? AND name=? LIMIT 1";
#		$gbl_info['values'] = '[s] '.$_POST['extension'];
		$gbl_info['values'] = '[i] '.$_POST['project'].', [s] '.$_POST['extension'];
		$stmt = $linkDB->prepare($gbl_info['command']);
#		$stmt->bind_param('s', $_POST['extension']);
		$stmt->bind_param('is', $_POST['project'], $_POST['extension']);
		$stmt->execute();
		$projects = $stmt->get_result();
		if ($projects->num_rows > 0) {
			echo "<f><msg>The extension name you entered already exists in the database, please use a different name and try again.</msg></f>";
			exit();
		}

		// add the new extension to the database
		$gbl_errs['error'] = "The requested project can not be updated in the database.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Extensions (disabled,pid,name,created,updated) VALUES ('0',?,?,'".$_."','".$_."')";
		$gbl_info['values'] = '[i] '.$_POST['project'].', [s] '.$_POST['extension'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('is', $_POST['project'], $_POST['extension']);
		$stmt->execute();

		echo "<s><msg>The extension has been added successfully!</msg><data uid='".$stmt->insert_id."'>".$_POST['extension']."</data></s>";
	}
	exit();




} else if ($_POST['action'] == 'delete') {					# DELETING some type of value from the database
	if ($_POST['target'] == 'admin') {
		if (USERS != '') {						# WARNING: we do NOT manipulate accounts to non-native Tracker DB tables - this will be the responsibility of the wrapper project!
			echo "<f><msg>Adjustment of an account in a non-native ".PROJECT." database table is not allowed. Please use the administrative section of the parent project.</msg></f>";
			exit();
		}

		$gbl_errs['error'] = "The requested user account can not be found in the database.";
		$gbl_info['command'] = "SELECT id,admin FROM ".PREFIX."Accounts WHERE username=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['admin'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['admin']);
		$stmt->execute();
		$admins = $stmt->get_result();
		if ($admins->num_rows == 0) {
			echo "<f><msg>The username you entered does NOT exist, please check your spelling and try again.</msg></f>";
			exit();
		}
		$admin = $admins->fetch_assoc();
		if ($admin['admin'] == 0) {
			echo "<f><msg>The username you entered is not currently an admin.</msg></f>";
			exit();
		}

		// update the admin flag to equal 0 in the DB
		$gbl_errs['error'] = "The requested user account can not be updated in the database.";
		$gbl_info['command'] = "UPDATE ".PREFIX."Accounts SET admin='0',updated='".$_."' WHERE username=?";
		$gbl_info['values'] = '[s] '.$_POST['admin'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['admin']);
		$stmt->execute();

		echo "<s><msg>The account has been removed as an admin successfully!</msg></s>";

	} else if ($_POST['target'] == 'project') {
		$id = '';
		foreach ($_POST as $key => $val) {
			if (strpos($key, 'chkProj') !== false) {		# if we've encountered a passed form object that's one of the checkboxes, then...
				if ($val == '0' || $val == 'off' || $val == 'false') { continue; }		# skip all those that are unchecked

				$id = substr($key, 7);				# isolate just the numeric part of the name

				// "delete" the desired project from the list
				$gbl_errs['error'] = "The requested project can not be deleted from the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."Projects SET disabled='1',updated='".$_."' WHERE id=?";
				$gbl_info['values'] = '[i] '.$id;
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('i', $id);
				$stmt->execute();

				// "delete" all associated extensions with the project
				$gbl_errs['error'] = "The associated extensions can not be deleted from the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."Extensions SET disabled='1',updated='".$_."' WHERE pid=?";
				$gbl_info['values'] = '[i] '.$id;
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('i', $id);
				$stmt->execute();
			}
		}

		echo "<s><msg>The selected project(s) and associated extension(s) have been deleted successfully!</msg></s>";

	} else if ($_POST['target'] == 'extension') {
		$id = '';
		foreach ($_POST as $key => $val) {
			if (strpos($key, 'chkExt') !== false) {			# if we've encountered a passed form object that's one of the checkboxes, then...
				if ($val == '0' || $val == 'off' || $val == 'false') { continue; }		# skip all those that are unchecked

				$id = substr($key, 6);				# isolate just the numeric part of the name

				// "delete" the desired extension from the list
				$gbl_errs['error'] = "The specified extension can not be deleted from the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."Extensions SET disabled='1',updated='".$_."' WHERE id=?";
				$gbl_info['values'] = '[i] '.$id;
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('i', $id);
				$stmt->execute();
			}
		}

		echo "<s><msg>The selected extension(s) have been deleted successfully!</msg></s>";
	}
	exit();
}

