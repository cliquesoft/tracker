<?php
# tracker.php	provides the relevant page IO for navigation of the system
#
# Created	2013/05/31 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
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
echo "<?xml version='1.0' encoding='UTF-8'?>\n";


#file_put_contents('debug.txt', print_r($_GET, true), FILE_APPEND);


if ($_POST['action'] == 'init' || $_POST['action'] == 'load') {		# INITIALIZING or LOADING various data
	# NOTE: we don't need to call loadUser since this information is already provided to ALL users
	if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }	# the connect2DB has its own error handling so we don't need to do it here!

	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (isset($_POST['project']))
		{ if (! validate($_POST['project'],20,'^[0-9]*$')) { exit(); } }

	# define general info for any error generated below
	$gbl_info['name']='Anonymous';
	$gbl_info['contact']='None';
	$gbl_info['other']='None';

	if ($_POST['target'] == 'issues') {
		# obtain all the project names
		$gbl_errs['error'] = "The requested issue can not be found in the database.";
		if ($_POST['username'] == '_guest' || $_POST['username'] == '') {	# if the user is NOT logged in, then...
			$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE disabled='0' AND status<>'resolved' AND status<>'duplicate' AND status<>'verified' AND pid=? ORDER BY id";
		} else {								# otherwise, we need to figure out any 'following' issues
			if (USERS == '')			# IF we need to access the native Tracker DB table, then...
				{ if (! loadUser(TIMEOUT,'gbl_user','rw','id',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) {exit();} }
			else					# OTHERWISE, we have mapped DB values, so pull the values from that table
				{ if (! loadUser(TIMEOUT,'gbl_user','rw','id',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'])) {exit();} }

			$gbl_info['command'] = "
				SELECT
					 tblIssues.*,IF(IFNULL(tblFollow.id,0),1,0) AS followed 
				FROM
					 ".PREFIX."Issues tblIssues 
				LEFT JOIN
					 ".PREFIX."Follow tblFollow ON (tblFollow.account=".$gbl_user['id']." AND tblFollow.disabled=0 AND tblFollow.issue=tblIssues.id) 
				WHERE
					 tblIssues.disabled='0' AND tblIssues.status<>'resolved' AND tblIssues.status<>'duplicate' AND tblIssues.status<>'verified' AND tblIssues.pid=? 
				ORDER BY
					 tblIssues.id
			";
		}
		$gbl_info['values'] = '[i] '.$_POST['project'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['project']);
		$stmt->execute();
		$issues = $stmt->get_result();
		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<issues>\n";

		$gbl_errs['error'] = "The updater of the project can not be found in the database.";
		$gbl_info['command'] = "
			SELECT
				 IFNULL(tblHistory.creator,?),tblAccounts.id,tblAccounts.alias 
			FROM
				 ".PREFIX."Accounts tblAccounts 
			LEFT JOIN
				 ".PREFIX."History tblHistory ON (tblAccounts.id=tblHistory.creator AND tblHistory.iid=?) 
			WHERE
				 tblAccounts.id=?
			ORDER BY
				 tblHistory.created 
			DESC LIMIT 1
		";
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param("iii", $creator, $id, $account);
		while ($issue = $issues->fetch_assoc()) {
			$creator = $issue['creator'];
			$id = $issue['id'];
			$account = $issue['creator'];

			$gbl_info['values'] = '[i] '.$issue['creator'].', [i] '.$issue['id'].', [i] '.$issue['creator'];
			$stmt->execute();
			$updater = $stmt->get_result()->fetch_assoc();

			echo "	   <issue uid='".$issue['id']."' severity='".$issue['severity']."' followed='".(array_key_exists('followed', $issue) ? $issue['followed'] : 0)."' created='".$issue['created']."' updated='".$issue['updated']."' by=\"".$updater['id']."|".$updater['alias']."\">".$issue['title']."</issue>\n";
		}
		echo "	</issues>\n";
		echo "   </xml>\n";
		echo "</s>\n";

	} else if ($_POST['target'] == 'projects') {
		# obtain all the project names
		$gbl_errs['error'] = "The list of projects can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Projects ORDER BY name";
		$gbl_info['values'] = 'None';
		$projects = $linkDB->query($gbl_info['command']);

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<projects>\n";
		while ($project = $projects->fetch_assoc()) { echo "	   <project uid='".$project['id']."'>".$project['name']."</project>\n"; }
		echo "	</projects>\n";
		echo "   </xml>\n";
		echo "</s>\n";

	} else if ($_POST['target'] == 'extensions') {
		// check that a project ID was passed (if not, it will be treated as if no projects are currently entered in the system, so just return a null result)
		if ($_POST['project'] == '' || $_POST['project'] == 'null' || $_POST['project'] == 'NULL') {
			echo "<s></s>\n";
			exit();
		}

		# obtain all the project names
		$gbl_errs['error'] = "The list of extensions can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Extensions WHERE pid=? and disabled='0' ORDER BY name";
		$gbl_info['values'] = '[i] '.$_POST['project'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['project']);
		$stmt->execute();
		$extensions = $stmt->get_result();

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<extensions>\n";
		while ($extension = $extensions->fetch_assoc()) { echo "	   <extension uid='".$extension['id']."'>".$extension['name']."</extension>\n"; }
		echo "	</extensions>\n";
		echo "   </xml>\n";
		echo "</s>\n";
	}
	exit();




} else if ($_POST['action'] == 'new') {		# CREATING a new record in the database
	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['txtCaptcha'],16,'[^a-zA-Z\- ]')) { exit(); }

	if (! validate($_POST['cmbType'],10,'{Adjustment|Bug|Feature}')) { exit(); }
	if (! validate($_POST['cmbSeverity'],10,'{Trivial|Minor|Mediocre|Major|Critical|Blocker}')) { exit(); }
	if (! validate($_POST['txtTitle'],128,'*')) { exit(); }
	if (! validate($_POST['cmbProject'],128,'![=<>]')) { exit(); }
	if (! validate($_POST['txtProjectVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
	if (! validate($_POST['cmbExtension'],128,'![=<>]')) { exit(); }
	if (! validate($_POST['txtExtensionVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
	if (! validate($_POST['cmbDevice'],8,'{Computer|Tablet|Phone|Other|All}')) { exit(); }
	if (! validate($_POST['cmbPlatform'],8,'{Android|BSD|iOS|Linux|MacOS|Windows|Unix|XiniX|Other|All}')) { exit(); }
	if (! validate($_POST['txtPlatformVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
	if (! validate($_POST['txtEdition'],32,'[^a-zA-Z0-9\-\. ]')) { exit(); }
	if (! validate($_POST['txtKernelVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }

	# check the captcha is valid (if it's enabled)
	if (CAPTCHAS) {
		if (empty($_POST['txtCaptcha'])) {
			echo "<f><msg>You must enter the captcha text before attempting to login.</msg></f>";
			exit();
		} else if (empty($_SESSION['captcha']) || trim(strtolower($_POST['txtCaptcha'])) != $_SESSION['captcha']) {
			echo "<f><msg>The captcha text you entered does NOT match what is found in the graphic, please try again.</msg></f>";
			exit();
		}
		unset($_SESSION['captcha']);
	}

	if (USERS == '')			# IF we need to access the native Tracker DB table, then...
		{ if (! loadUser(TIMEOUT,'gbl_user','rw','id,email',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) {exit();} }
	else					# OTHERWISE, we have mapped DB values, so pull the values from that table
		{ if (! loadUser(TIMEOUT,'gbl_user','rw','id,email',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'])) {exit();} }

	if ($_POST['target'] == 'issue') {
		// check that a name was given for the project
		if ($_POST['txtTitle'] == '' || $_POST['txtTitle'] == 'null' || $_POST['txtTitle'] == 'NULL') {
			echo "<f><msg>You must provide a title for the issue before associating it with a project.</msg></f>";
			exit();
		}

		// check that a name was given for the project
		if ($_POST['cmbProject'] == '' || $_POST['cmbProject'] == 'null' || $_POST['cmbProject'] == 'NULL') {
			echo "<f><msg>You must provide the project before adding an issue to its list.</msg></f>";
			exit();
		}

		// adjust values due to mySQL putting in a default value when none were specified
		if ($_POST['cmbExtension'] == '' || $_POST['cmbExtension'] == 'null' || $_POST['cmbExtension'] == 'NULL') { $ext=NULL; } else { $ext=$_POST['cmbExtension']; }

# VER2 - will have to use generic form names instead of three character prefix (txt..., chk...) so that the visual developers won't have a textbox named cmb... if their design differs in what objects are used for input	PERHAPS use a single character prefix such as n=number,s=string,c=character,... as used elsewhere in our js code

		$gbl_errs['error'] = "The new issue could not be created.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Issues (disabled,title,did,tid,pid,pv,eid,ev,device,os,oe,ov,kv,type,status,severity,assigned,creator,created,updated) VALUES ('0',?,'0','0',?,?,?,?,?,?,?,?,?,?,'unconfirmed',?,'','".$gbl_user['id']."','".$_."','".$_."')";
		$gbl_info['values'] = '[s] '.addslashes($_POST['txtTitle']).', [s] '.addslashes($_POST['cmbProject']).', [s] '.$_POST['txtProjectVer'].', [s] '.$ext.', [s] '.$_POST['txtExtensionVer'].', [s] '.$_POST['cmbDevice'].', [s] '.$_POST['cmbPlatform'].', [s] '.addslashes($_POST['txtEdition'].', [s] '.$_POST['txtPlatformVer'].', [s] '.$_POST['txtKernelVer'].', [s] '.$_POST['cmbType'].', [s] '.$_POST['cmbSeverity']);
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('ssssssssssss', $_POST['txtTitle'], $_POST['cmbProject'], $_POST['txtProjectVer'], $ext, $_POST['txtExtensionVer'], $_POST['cmbDevice'], $_POST['cmbPlatform'], $_POST['txtEdition'], $_POST['txtPlatformVer'], $_POST['txtKernelVer'], $_POST['cmbType'], $_POST['cmbSeverity']);
		$stmt->execute();
		$acct_id = $stmt->insert_id;	# store the 'id' of the account that was just created

		echo "<s><msg>The issue has been created successfully!</msg><data project='".$_POST['cmbProject']."' id='".$acct_id."' severity='".$_POST['cmbSeverity']."' created='".$_."' updated='".$_."'>".safeXML($_POST['txtTitle'])."</data></s>";
	}
	exit();




} else if ($_POST['action'] == 'search') {	# SEARCHING for matching issues in the database
	# NOTE: we don't need to call loadUser since this information is already provided to ALL users
	if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }	# the connect2DB has its own error handling so we don't need to do it here!

	if ($_POST['target'] == 'issues') {
		if (ctype_digit(strval($_POST['keywords']))) {		# if the user entered a specific issue ID, then pull that info
			$gbl_errs['error'] = "The requested issue can not be found in the database.";
			$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE id=? LIMIT 1";
			$gbl_info['values'] = '[i] '.$_POST['keywords'];
			$issues = $linkDB->query($gbl_info['command']);
		} else {						# otherwise, lets pull all the matches based on keywords
			if (strtolower($_POST['all']) == 'true' || $_POST['all'] == '1') {		#   if the 'search even resolved issues' checkbox was checked, then...
				$gbl_errs['error'] = "The requested issues (all) can not be found in the database.";
				$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE pid=? AND title LIKE ?";
				$gbl_info['values'] = '[i] '.$_POST['project'].', [s] '.$_POST['keywords'];
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('is', $_POST['project'], $keywords);
				$keywords = '%'.$_POST['keywords'].'%';
				$stmt->execute();
				$issues = $stmt->get_result();
			} else {									#   otherwise, we need to search through all issues but the closed ones
				$gbl_errs['error'] = "The requested issues can not be found in the database.";
				$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE pid=? AND status<>'resolved' AND title LIKE ?";
				$gbl_info['values'] = '[i] '.$_POST['project'].', [s] '.$_POST['keywords'];
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('is', $_POST['project'], $keywords);
				$keywords = '%'.$_POST['keywords'].'%';
				$stmt->execute();
				$issues = $stmt->get_result();
			}
		}

		echo "<s>";
		echo "   <xml>";
		echo "	<issues>";
		while ($issue = $issues->fetch_assoc()) {
			if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
				if (! loadUser(TIMEOUT,'gbl_user','ro','id,first,last,alias',PREFIX.'Accounts','id','i|'.$issue['creator'])) { exit(); }

				# decrypt the account information
				$salt = file_get_contents('../../denaccess');				# decrypt the users 'personal encryption string' (pes)
				$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);		# use the 'pes' to decrypt the users account fields
				if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

				echo "	   <issue uid='".$issue['id']."' severity='".$issue['severity']."' created='".$issue['created']."' updated='".$issue['updated']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['alias']."\">".safeXML($issue['title'])."</issue>";
			} else {						# OTHERWISE, we have mapped DB values, so pull the values from that table
				if (! loadUser(TIMEOUT,'gbl_user','ro',UID.','.FIRST.','.LAST.','.ALIAS,PREFIX.USERS,UID,'i|'.$issue['creator'])) { exit(); }

				echo "	   <issue uid='".$issue['id']."' severity='".$issue['severity']."' created='".$issue['created']."' updated='".$issue['updated']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[ALIAS]."\">".safeXML($issue['title'])."</issue>";
			}

		}
		echo "	</issues>";
		echo "   </xml>";
		echo "</s>";
	}




} else if ($_POST['action'] == 'follow' || $_POST['action'] == 'unfollow') {	# (UN)FOLLOWING an issue in the database
	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['issue'],20,'^[0-9]*$')) { exit(); }

	if ($_POST['username'] == '_guest' || $_POST['username'] == '') {
		echo "<f><msg>You must login before you can follow any issues.</msg></f>";
		exit();
	}

	if (USERS == '')			# IF we need to access the native Tracker DB table, then...
		{ if (! loadUser(TIMEOUT,'gbl_user','rw','id',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) {exit();} }
	else					# OTHERWISE, we have mapped DB values, so pull the values from that table
		{ if (! loadUser(TIMEOUT,'gbl_user','rw','id',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'])) {exit();} }

	if ($_POST['target'] == 'issue' && $_POST['action'] == 'follow') {
		$gbl_errs['error'] = "The issue to follow could not be created in the database.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Follow (disabled,issue,account,created) VALUES ('0',?,'".$gbl_user['id']."','".$_."')";
		$gbl_info['values'] = '[i] '.addslashes($_POST['issue']);
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();

		echo "<s><msg>You are now following this issue and will be alerted when it's updated!</msg></s>";
		exit();
	} else if ($_POST['target'] == 'issue' && $_POST['action'] == 'unfollow') {
		$gbl_errs['error'] = "The issue to unfollow could not be updated in the database.";
		$gbl_info['command'] = "UPDATE ".PREFIX."Follow SET disabled='1' WHERE account='".$gbl_user['id']."' AND issue=?";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();

		echo "<s><msg>You are now no longer following this issue.</msg></s>";
		exit();
	}




} else {	# SEARCHING for matching issues in the database
	echo "<f><msg>A major problem has occurred!</msg></f>";
}
?>
