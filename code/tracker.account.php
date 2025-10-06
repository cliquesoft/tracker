<?php
# account.php	provides the relevant page IO for user accounts tasks
#
# Created	2013/04/24 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
# Updated	2019/11/25 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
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

header('Content-Type: text/xml; charset=utf-8');
echo "<?xml version='1.0' encoding='UTF-8'?>";




if ($_POST['action'] == 'load' && $_POST['target'] == 'account') {		# Load the account info in the popup
	# if we need to load the screen for a possible account creation, then...
	if ($_POST['username'] == '') {						# check for the 'username' cookie value
		echo "<s>\n";
		echo "   <xml>\n";
		echo "   </xml>\n";
		echo "</s>\n";
		exit();
	}

	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }

	# process the account according to the app's config settings
	if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
		if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) { exit(); }

		# decrypt the account information
		$salt = file_get_contents('../../denaccess');				# decrypt the users 'personal encryption string' (pes)
		$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields

		if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset
		if ($gbl_user['answer1'] != '') { $gbl_user['answer1'] = Cipher::decrypt($gbl_user['answer1'], $gbl_user['pes']); }
		if ($gbl_user['answer2'] != '') { $gbl_user['answer2'] = Cipher::decrypt($gbl_user['answer2'], $gbl_user['pes']); }
		if ($gbl_user['answer3'] != '') { $gbl_user['answer3'] = Cipher::decrypt($gbl_user['answer3'], $gbl_user['pes']); }

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<profile id='".$gbl_user['id']."' created='".$gbl_user['created']."' updated='".$gbl_user['updated']."' login='".$gbl_user['login']."' />\n";
		echo "	<identity username=\"".$gbl_user['username']."\" alias=\"".$gbl_user['alias']."\" first=\"".$gbl_user['first']."\" last=\"".$gbl_user['last']."\" />\n";
		echo "	<contact email=\"".$gbl_user['email']."\" />\n";
#		echo "	<images avatar=\"".$avatar."\" logo=\"".$logo."\" />";
		echo "	<security>\n";
		echo "		<question id='1'>".safeXML($gbl_user['question1'])."</question>\n";
		echo "		<answer id='1'>".safeXML($gbl_user['answer1'])."</answer>\n";
		echo "		<question id='2'>".safeXML($gbl_user['question2'])."</question>\n";
		echo "		<answer id='2'>".safeXML($gbl_user['answer2'])."</answer>\n";
		echo "		<question id='3'>".safeXML($gbl_user['question3'])."</question>\n";
		echo "		<answer id='3'>".safeXML($gbl_user['answer3'])."</answer>\n";
		echo "	</security>\n";
		echo "   </xml>\n";
		echo "</s>\n";
	} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table	NOTE: we do NOT include security questions and answers since that should be part of the wrapper project
		if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'])) { exit(); }

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<profile id='".UID."' created='' updated='' login='' />\n";
		echo "	<identity username=\"".$gbl_user[USERNAME]."\" alias=\"".$gbl_user[ALIAS]."\" first=\"".$gbl_user[FIRST]."\" last=\"".$gbl_user[LAST]."\" />\n";
		echo "	<contact email=\"".$gbl_user[EMAIL]."\" />\n";
#		echo "	<images avatar=\"".$avatar."\" logo=\"".$logo."\" />";
		echo "	<security>\n";
		echo "		<question id='1'></question>\n";
		echo "		<answer id='1'></answer>\n";
		echo "		<question id='2'></question>\n";
		echo "		<answer id='2'></answer>\n";
		echo "		<question id='3'></question>\n";
		echo "		<answer id='3'></answer>\n";
		echo "	</security>\n";
		echo "   </xml>\n";
		echo "</s>\n";
	}
	exit();


} else if ($_POST['target'] == 'account') {	# Affecting an account in some way (creating/updating)
	// perform some checks before any IO
	if ($_POST['txtFirstName'] == '') {
		echo "<f><msg>You must provide a first name before creating or saving account information.</msg></f>";
		exit();
	} else if ($_POST['txtUsername'] == '') {
		echo "<f><msg>You must provide a username before creating or saving account information.</msg></f>";
		exit();
	} else if ($_POST['txtEmail'] == '') {
		echo "<f><msg>You must provide an email address before creating or saving account information.</msg></f>";
		exit();
	} else if ($_POST['txtPassword'] == '' && $_POST['SID'] == '') {		# only use this check if we're CREATING an account
		echo "<f><msg>You must provide a password before creating an account.</msg></f>";
		exit();
	}

	// validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['txtCaptcha'],16,'[^a-zA-Z\- ]')) { exit(); }
	if (! validate($_POST['action'],6,'{create|save}')) { exit(); }

	if (! validate($_POST['txtUsername'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['txtPassword'],32,'![=<>;]')) { exit(); }
	if (! validate($_POST['txtConfirm'],32,'![=<>;]')) { exit(); }
	if (! validate($_POST['txtAlias'],32,'![=<>;]')) { exit(); }
	if (! validate($_POST['txtFirstName'],24,'[^a-zA-Z\-]')) { exit(); }
	if (! validate($_POST['txtLastName'],24,'[^a-zA-Z0-9\-\. ]')) { exit(); }
	if (! validate($_POST['txtEmail'],128,'[^a-zA-Z0-9@_\-\.]')) { exit(); }
	if (! validate($_POST['txtQuestion01'],64,"![=<>;]")) { exit(); }
	if (! validate($_POST['txtQuestion02'],64,"![=<>;]")) { exit(); }
	if (! validate($_POST['txtQuestion03'],64,"![=<>;]")) { exit(); }
	if (! validate($_POST['txtAnswer01'],32,"![=<>;]")) { exit(); }
	if (! validate($_POST['txtAnswer02'],32,"![=<>;]")) { exit(); }
	if (! validate($_POST['txtAnswer03'],32,"![=<>;]")) { exit(); }

	// check the captcha is valid (if it's enabled)
	if (CAPTCHAS) {
		if (empty($_POST['txtCaptcha'])) {
			echo "<f><msg>You must enter the captcha text before attempting to save or create an account.</msg></f>";
			exit();
		} else if (empty($_SESSION['captcha']) || trim(strtolower($_POST['txtCaptcha'])) != $_SESSION['captcha']) {
			echo "<f><msg>The captcha text you entered does NOT match what is found in the graphic, please try again.</msg></f>";
			exit();
		}
		unset($_SESSION['captcha']);
	}
	$salt = file_get_contents('../../denaccess');				# store the encryption string

	// now write the data to the DB
	if ($_POST['action'] == 'create') {			# CREATING AN ACCOUNT
# VER2 - way to do this better?
#		https://stackoverflow.com/questions/36205727/aes-decrypt-how-do-you-check-value-is-already-decrypted-in-mysql

		if (USERS != '') {				# WARNING: we do NOT add accounts to non-native Tracker DB tables - this will be the responsibility of the wrapper project!
			echo "<f><msg>Creation of an account in a non-native ".PROJECT." database table is not allowed. Please use the account section of the parent project.</msg></f>";
			exit();
		}

		# connect to the DB for writing below
		if (! connect2DB(DBHOST,DBNAME,DBUNRW,DBPWRW)) { exit(); }		# since the errors from this function are handled internal, we can just 'exit()' during a failure

		# check that the username is unique in the DB
		$gbl_errs['error'] = "An error occurred while checking for duplicate usernames.";
		$gbl_info['command'] = "SELECT id FROM ".PREFIX."Accounts WHERE username=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['txtUsername'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['txtUsername']);
		$stmt->execute();
		$username = $stmt->get_result()->fetch_assoc();
		if ($username) { echo "<f><msg>The username you entered is already in use, please try something different.</msg></f>"; exit(); }

		# check that the email address is unique in the DB
		$gbl_errs['error'] = "An error occurred while checking for duplicate email addresses.";
		$gbl_info['command'] = "SELECT id FROM ".PREFIX."Accounts WHERE email=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['txtEmail'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['txtEmail']);
		$stmt->execute();
		$email = $stmt->get_result()->fetch_assoc();
		if ($email) { echo "<f><msg>The email address you entered is already in use, please try something different.</msg></f>"; exit(); }

		// create the 'pes' value
		$pes = Cipher::create_encryption_key();
		$encPES = Cipher::encrypt($pes, $salt);

		// now encryption vital parts of the account information
		if ($_POST['txtLastName'] == '') { $last = "NULL"; } else { $last = '"'.Cipher::encrypt($_POST['txtLastName'], $pes).'"'; }
		$a1 = Cipher::encrypt($_POST['txtAnswer01'], $pes);
		$a2 = Cipher::encrypt($_POST['txtAnswer02'], $pes);
		$a3 = Cipher::encrypt($_POST['txtAnswer03'], $pes);

		// this section deals with the encryption of the users password
		$hash = md5($_POST['txtPassword']);						# hash the password and store that value, not the actual password!!!	https://stackoverflow.com/questions/9262109/simplest-two-way-encryption-using-php
		$encrypted = Cipher::encrypt($hash, $pes); 

		# if we've made it here, we're good to write to the DB
		$gbl_errs['error'] = "The new user account could not be created.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Accounts (admin,disabled,attempts,status,pes,alias,username,password,email,first,last,question1,answer1,question2,answer2,question3,answer3,created,updated,login,logout,notes) VALUES ('0','1','0','verfying',\"".$encPES."\",?,?,\"".$encrypted."\",?,?,".$last.",?,\"".$a1."\",?,\"".$a2."\",?,\"".$a3."\",'".$_."','".$_."','','','')";
		$gbl_info['values'] = '[s] '.$_POST['txtAlias'].', [s] '.$_POST['txtUsername'].', [s] '.$_POST['txtEmail'].', [s] '.$_POST['txtFirstName'].', [s] '.addslashes($_POST['txtQuestion01']).', [s] '.addslashes($_POST['txtQuestion02']).', [s] '.addslashes($_POST['txtQuestion03']);
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('sssssss', $_POST['txtAlias'], $_POST['txtUsername'], $_POST['txtEmail'], $_POST['txtFirstName'], $_POST['txtQuestion01'], $_POST['txtQuestion02'], $_POST['txtQuestion03']);
		$stmt->execute();
		$acct_id = $stmt->insert_id;	# store the 'id' of the account that was just created

		# make the necessary directories for the account content
		$gbl_errs['error'] = "Can not create the users 'home' directory.";
		$gbl_info['command'] = "mkdir(\"../home/".$_POST['txtUsername']."\", 0775, true)";
		$gbl_info['values'] = "None";
		$gbl_info['name'] = $_POST['txtFirstName'].' '.$_POST['txtLastName'];
		$gbl_info['contact'] = $_POST['txtEmail'];
		$gbl_info['other'] = '[username] '.$_POST['txtUsername'];
		mkdir("../home/".$_POST['txtUsername']."", 0775, true);

		$gbl_errs['error'] = "Can not create the users associated 'imgs' symlink.";
		$gbl_info['command'] = "symlink(\"../../imgs/default\",\"../home/".$_POST['txtUsername']."/imgs\")";
		symlink("../../imgs/default","../home/".$_POST['txtUsername']."/imgs");

		$gbl_errs['error'] = "Can not create the users associated 'look' symlink.";
		$gbl_info['command'] = "symlink(\"../../look/default\",\"../home/".$_POST['txtUsername']."/look\")";
		symlink("../../look/default","../home/".$_POST['txtUsername']."/look");

		if ($gbl_uriProject == '') { $gbl_uriProject = str_replace($_SERVER['REQUEST_URI'], '/', $_SERVER['HTTP_REFERER']); }		# if the project does NOT have this value set, obtain it briefly so verifyEmail() works correctly
		if (! verifyEmail('id',$acct_id,'disabled','0',$_POST['txtUsername'],$_POST['txtEmail'],'a')) {
			sendMail($gbl_emailHackers,$gbl_nameHackers,$gbl_emailNoReply,$gbl_nameNoReply,'*** Account Creation Error ***',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."/home/guest/imgs/email_error.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".PROJECT."</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Account Creation Error</h2><br />\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nTeam,<br />\n<br />\nOne of our users was attempting to interact with our site, but encountered an error which has been included below.  Please investigate and correct this problem as soon as possible.  If the problem warrants contacting the end user, please do so as well by referencing the relevant information below:<br />\n<br />\n<br />\nUsername: ".$gbl_user['username']."<br />\nAddress: ".$gbl_user['email']."<br />\n<br />\nProject: ".PROJECT."<br />\nModule: ".MODULE."<br />\nScript: ".SCRIPT."<br />\n<br />\nDB Host: ".DBHOST."<br />\nDB Name: ".DBNAME."<br />\nDB Prefix: ".PREFIX."<br />\n<br />\nOur Error: Sending the email address verification message failed.<br />\nverifyEmail() Error: ".$gbl_errs[0]."<br />\n<br />\nExecuted Call: verifyEmail('id',".$acct_id.",'disabled','0',".$_POST['txtUsername'].",".$_POST['txtEmail'].",'a')<br />\n<br />\nVar Dump:<br />\n".print_r($_POST, true)."<br />\n<br />\n[".SCRIPT."; Create > Account]<br />\n<br />\nSincerely,<br />\n".PROJECT." Staff\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n</table>\n</body>\n</html>");
			exit();
		}
		echo "<s><msg>Your account has been created successfully, be sure to check your email to verify your email address to finish the account creation process.</msg></s>";
		exit();
	}


	# if we've made it here, we are updating an existing account
	if (USERS != '') {				# WARNING: we do NOT add accounts to non-native Tracker DB tables - this will be the responsibility of the wrapper project!
		echo "<f><msg>Updating account information in a non-native ".PROJECT." database table is not allowed. Please use the account section of the parent project.</msg></f>";
		exit();
	}

	if (! loadUser(TIMEOUT,'gbl_user','rw','*',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) { exit(); }

	$pes = Cipher::decrypt($gbl_user['pes'], $salt);				# use the 'pes' to decrypt the users hashed password

	# if the username has been changed, then check that it's still unique
	if ($gbl_user['username'] != $_POST['txtUsername']) {
		$gbl_errs['error'] = "An error occurred while checking for duplicate usernames.";
		$gbl_info['command'] = "SELECT id FROM ".PREFIX."Accounts WHERE username=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['txtUsername'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['txtUsername']);
		$stmt->execute();
		$username = $stmt->get_result()->fetch_assoc();
		if ($username) { echo "<f><msg>The username you entered is already in use, please try something different.</msg></f>"; exit(); }
	}

	# if the email address has been changed, then check that it's still unique
	$status = '';						# set the initial value
	if ($gbl_user['email'] != $_POST['txtEmail']) {
		$gbl_errs['error'] = "An error occurred while checking for duplicate email addresses.";
		$gbl_info['command'] = "SELECT id FROM ".PREFIX."Accounts WHERE email=? LIMIT 1";
		$gbl_info['values'] = '[s] '.$_POST['txtEmail'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $_POST['txtEmail']);
		$stmt->execute();
		$email = $stmt->get_result()->fetch_assoc();
		if ($email) { echo "<f><msg>The email address you entered is already in use, please try something different.</msg></f>"; exit(); }

		$name = 'Unknown User';
		if ($gbl_user['first'] != '') { $name = $gbl_user['first']; }
		else if ($gbl_user['alias'] != '') { $name = $gbl_user['alias']; }
		else if ($gbl_user['username'] != '') { $name = $gbl_user['username']; }

		if ($gbl_uriProject == '') { $gbl_uriProject = str_replace($_SERVER['REQUEST_URI'], '/', $_SERVER['HTTP_REFERER']); }		# if the project does NOT have this value set, obtain it briefly so verifyEmail() works correctly
		if (! verifyEmail('id',$gbl_user['id'],'disabled','0',$name,$_POST['txtEmail'],'a')) {
			sendMail($gbl_emailHackers,$gbl_nameHackers,$gbl_emailNoReply,$gbl_nameNoReply,'*** Account Update Error ***',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."home/guest/imgs/email_error.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".PROJECT."</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Account Update Error</h2><br />\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nTeam,<br />\n<br />\nOne of our users was attempting to interact with our site, but encountered an error which has been included below.  Please investigate and correct this problem as soon as possible.  If the problem warrants contacting the end user, please do so as well by referencing the relevant information below:<br />\n<br />\n<br />\nUsername: ".$gbl_user['username']."<br />\nAddress: ".$gbl_user['email']."<br />\n<br />\nProject: ".PROJECT."<br />\nModule: ".MODULE."<br />\nScript: ".SCRIPT."<br />\n<br />\nDB Host: ".DBHOST."<br />\nDB Name: ".DBNAME."<br />\nDB Prefix: ".PREFIX."<br />\n<br />\nOur Error: Sending the new email address verification message failed.<br />\nverifyEmail() Error: ".$gbl_errs[0]."<br />\n<br />\nExecuted Call: verifyEmail('id',".$gbl_user['id'].",'disabled','0',".$_POST['txtUsername'].",".$_POST['txtEmail3'].",'a')<br />\n<br />\nVar Dump:<br />\n".print_r($_POST, true)."<br />\n<br />\n[".SCRIPT."; Save > Account]<br />\n<br />\nSincerely,<br />\n".PROJECT." Staff\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n</table>\n</body>\n</html>");
			exit();
		}
		$status = "disabled='1',status='verfying',";
	}

	# if the password has been changed, then...
	$password = '';
	if ($_POST['txtPassword'] != '' && $_POST['txtConfirm'] != '') {			# if we need to update the password, then...	NOTE: this option is ONLY available when NOT using mapped DB fields since the "wrapper" project will have its own way of processing passwords
		if ($_POST['txtPassword'] != $_POST['txtConfirm']) { echo "<f><msg>The updated password and the confirmation do not match, please try again.</msg></f>"; exit(); }

		// this section deals with the encryption of the users password
		$hash = md5($_POST['txtPassword']);						# hash the password and store that value, not the actual password!!!	https://stackoverflow.com/questions/9262109/simplest-two-way-encryption-using-php
		$encrypted = Cipher::encrypt($hash, $pes); 
		$password = "password=\"".$encrypted."\",";
	}

	# if we've made it here, we can update the account values, so lets perform our encryption
	$last = Cipher::encrypt($_POST['txtLastName'], $pes);
	$a1 = Cipher::encrypt($_POST['txtAnswer01'], $pes);
	$a2 = Cipher::encrypt($_POST['txtAnswer02'], $pes);
	$a3 = Cipher::encrypt($_POST['txtAnswer03'], $pes);

	# if we've made it here, we're good to write to the DB
	$gbl_errs['error'] = "The existing user account could not be updated.";
	$gbl_info['command'] = "UPDATE ".PREFIX."Accounts SET ".$status.$password."first=?,last=\"".$last."\",alias=?,username=?,email=?,question1=?,question2=?,question3=?,answer1=\"".$a1."\",answer2=\"".$a2."\",answer3=\"".$a3."\",updated='".$_."' WHERE username=?";
	$gbl_info['values'] = '[s] '.$_POST['txtFirstName'].', [s] '.$_POST['txtAlias'].', [s] '.$_POST['txtUsername'].', [s] '.$_POST['txtEmail'].', [s] '.addslashes($_POST['txtQuestion01']).', [s] '.addslashes($_POST['txtQuestion02']).', [s] '.addslashes($_POST['txtQuestion03'].', [s] '.$gbl_user['username']);
	$stmt = $linkDB->prepare($gbl_info['command']);
	$stmt->bind_param('ssssssss', $_POST['txtFirstName'], $_POST['txtAlias'], $_POST['txtUsername'], $_POST['txtEmail'], $_POST['txtQuestion01'], $_POST['txtQuestion02'], $_POST['txtQuestion03'], $gbl_user['username']);
	$stmt->execute();

	# check that the username hasn't been changed; if it has, we need to change the associated account DIRECTORY name
	if ($gbl_user['username'] != $_POST['txtUsername']) {		# if the user is changing their username, then...
		$gbl_errs['error'] = "Can not rename the users 'home' directory.";
		$gbl_info['command'] = "rename(\"../home/".$gbl_user['username']."\", \"../home/".$_POST['txtUsername']."\")";
		rename("../home/".$gbl_user['username'], "../home/".$_POST['txtUsername']);	# rename the home/$username directory
	}

	if ($gbl_user['email'] != $_POST['txtEmail'])			# if the user changed their email address, then...
		{ echo "<s><msg>Your account has been updated successfully, but you will need to check your mail to verify your new email address before continuing.</msg><data>".$_POST['txtUsername']."</data></s>"; }
	else								# otherwise any other profile field was changed, so...
		{ echo "<s><msg>Your account has been updated successfully!</msg><data>".$_POST['txtUsername']."</data></s>"; }
	exit();

# http://stackoverflow.com/questions/4361774/mysql-update-multiple-tables-with-one-query




} else {					// otherwise, we need to indicate that an invalid request was made

	echo "<f><msg>An invalid request has occurred, our staff has been notified.</msg></f>";
	sendMail($gbl_emailCrackers,$gbl_nameCrackers,$gbl_emailNoReply,$gbl_nameNoReply,'!!! Possible Cracking Attempt !!!',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='http://".$gbl_uriModule."/home/guest/imgs/email_error.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".$gbl_nameProject."</h1>\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Possible Cracking Attempt</h2><br />\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\nTeam,<br />\n<br />\nWe might have had a possible cracking attempt made on ".$_.", from ".$_SERVER['REMOTE_ADDR'].", while attempting to pass an invalid API value.  Please investigate and correct this problem as soon as possible.  If the problem warrants contacting the end user, please do so as well by referencing the relevant information below:<br />\n<br />\n<br />\nUsername: ".$gbl_user['username']."<br />\nAddress: ".$gbl_user['email']."<br />\n<br />\nProject: ".PROJECT."<br />\nModule: ".MODULE."<br />\nScript: ".SCRIPT."<br />\n<br />\nDB Host: ".DBHOST."<br />\nDB Name: ".DBNAME."<br />\nDB Prefix: ".PREFIX."<br />\n<br />\nOur Error: An invalid API value was passed to the script.<br />\n<br />\nVar Dump:<br />\n".print_r($_GET, true)."<br />\n".print_r($_POST, true)."<br />\n<br />\n[".SCRIPT."; Body]<br />\n<br />\nSincerely,<br />\n".$gbl_nameProject." Staff\n</p>\n</td>\n<td>&nbsp;</td>\n</tr>\n</table>\n</body>\n</html>");



}
?>
