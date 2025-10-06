<?php
# issue.php	provides the relevant page IO
#
# Created	2013/06/03 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
# Updated	2019/10/15 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
#
# Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
# device, this software is licensed under the Cliquesoft Public License (CPLv2)
# as found on the Cliquesoft website at www.cliquesoft.org.
#
# This program is distributed in the hope that it will be useful, but WITHOUT
# ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
# FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.
#
# ADDITIONAL:
# stackoverflow.com/questions/570521/how-to-get-the-last-field-in-a-mysql-database-with-php?rq=1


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




if ($_POST['action'] == 'init' || $_POST['action'] == 'load') {		# INITIALIZING or LOADING various data
	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['issue'],20,'^[0-9]*$')) { exit(); }

	# NOTE: we don't need to call loadUser since this information is already provided to ALL users
	if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }	# the connect2DB has its own error handling so we don't need to do it here!

	# define common values for any encountered errors
	$gbl_info['name']='Anonymous';					# define general info for any error generated below
	$gbl_info['contact']='None';
	$gbl_info['other']='None';

	if ($_POST['target'] == 'details') {
		# obtain all the project names
		$gbl_errs['error'] = "The requested issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE id=? AND disabled='0' LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$detail = $stmt->get_result()->fetch_assoc();

		$gbl_errs['error'] = "The requested project can not be found in the database.";
		$gbl_info['command'] = "SELECT name FROM ".PREFIX."Projects WHERE id='".$detail['pid']."' AND disabled='0' LIMIT 1";
		$gbl_info['values'] = 'None';
		$stmt = $linkDB->query($gbl_info['command']);
		$project = $stmt->fetch_assoc();

		$gbl_errs['error'] = "The requested extension can not be found in the database.";
		$gbl_info['command'] = "SELECT name FROM ".PREFIX."Projects WHERE id='".$detail['eid']."' AND disabled='0' LIMIT 1";
		$stmt = $linkDB->query($gbl_info['command']);
		$extension = $stmt->fetch_assoc();

		# obtain the 'Assigned' name
		if ($detail['assigned'] == 0) {
			$assigned = 'Unassigned';
		} else {
			$gbl_errs['error'] = "The requested account alias (assigned) can not be found in the database.";
			if (USERS == '')			# IF we need to access the native Tracker DB table, then...
				{ $gbl_info['command'] = "SELECT alias FROM ".PREFIX."Accounts WHERE id='".$detail['assigned']."' LIMIT 1"; }
			else
				{ $gbl_info['command'] = "SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$detail['assigned']."' LIMIT 1"; }
			$stmt = $linkDB->query($gbl_info['command']);
			$Assigned = $stmt->fetch_assoc();
			if (USERS == '')
				{ if ($Assigned['alias'] == '') { $assigned = 'Unspecified'; } else { $assigned = $Assigned['alias']; } }
			else
				{ if ($Assigned[ALIAS] == '') { $assigned = 'Unspecified'; } else { $assigned = $Assigned[ALIAS]; } }
		}

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<details uid='".$detail['id']."' project=\"".$detail['pid']."|".addslashes($project['name'])."\" pv='".$detail['pv']."' extension=\"".$detail['eid']."|".addslashes($extension['name'])."\" ev='".$detail['ev']."' device='".$detail['device']."' os='".$detail['os']."' oe='".$detail['oe']."' ov='".$detail['ov']."' kv='".$detail['kv']."' type='".$detail['type']."' status='".$detail['status']."' severity='".$detail['severity']."' assigned=\"".$detail['assigned']."|".addslashes($assigned)."\">".$detail['title']."</details>\n";
		echo "   </xml>\n";
		echo "</s>\n";
		exit();

	} else if ($_POST['target'] == 'history') {
		// obtain all the Detail history for this issue
		$gbl_errs['error'] = "The requested issue history can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."History WHERE iid=? ORDER BY created";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$history = $stmt->get_result();

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<history>\n";
		while ($change = $history->fetch_assoc()) {
			if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','id','i|'.$change['creator'])) { exit(); }

				# decrypt the account information
				$salt = file_get_contents('../../denaccess');					# decrypt the users 'personal encryption string' (pes)
				$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields
				if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

				# we have to process the 'Assigned' value specifically so we show the names instead of database 'id' values
				if ($change['category'] == 'Assigned') {
					$gbl_errs['error'] = "The old history assigned value can not be found in the database.";
					$gbl_info['command'] = "SELECT alias FROM ".PREFIX."Accounts WHERE id='".$change['old']."' LIMIT 1";
					$gbl_info['values'] = 'None';
					$stmt = $linkDB->query($gbl_info['command']);
					$old = $stmt->fetch_assoc();
					if (! $old || $change['old'] == 0) { $change['old'] = 'Unassigned'; }
					else { if ($old['alias'] == '') { $change['old'] = 'Unspecified'; } else { $change['old'] = $old['alias']; } }

					$gbl_errs['error'] = "The new history assigned value can not be found in the database.";
					$gbl_info['command'] = "SELECT alias FROM ".PREFIX."Accounts WHERE id='".$change['new']."' LIMIT 1";
					$stmt = $linkDB->query($gbl_info['command']);
					$new = $stmt->fetch_assoc();
					if (! $new || $change['new'] == 0) { $change['new'] = 'Unassigned'; }
					else { if ($new['alias'] == '') { $change['new'] = 'Unspecified'; } else { $change['new'] = $new['alias']; } }
				}

				echo "	   <change date='".$change['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['alias']."\" cat='".$change['category']."' old=\"".addslashes($change['old'])."\" new=\"".addslashes($change['new'])."\" />\n";
			} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,UID,'i|'.$change['creator'])) { exit(); }

				# we have to process the 'Assigned' value specifically so we show the names instead of database 'id' values
				if ($change['category'] == 'Assigned') {
					$gbl_errs['error'] = "The old history assigned value can not be found in the database.";
					$gbl_info['command'] = "SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$change['old']."' LIMIT 1";
					$gbl_info['values'] = 'None';
					$stmt = $linkDB->query($gbl_info['command']);
					$old = $stmt->fetch_assoc();
					if (! $old || $change['old'] == 0) { $change['old'] = 'Unassigned'; }
					else { if ($old[ALIAS] == '') { $change['old'] = 'Unspecified'; } else { $change['old'] = $old[ALIAS]; } }

					$gbl_errs['error'] = "The new history assigned value can not be found in the database.";
					$gbl_info['command'] = "SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$change['new']."' LIMIT 1";
					$stmt = $linkDB->query($gbl_info['command']);
					$new = $stmt->fetch_assoc();
					if (! $new || $change['new'] == 0) { $change['new'] = 'Unassigned'; }
					else { if ($new[ALIAS] == '') { $change['new'] = 'Unspecified'; } else { $change['new'] = $new[ALIAS]; } }
				}

				echo "	   <change date='".$change['created']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[ALIAS]."\" cat='".$change['category']."' old=\"".addslashes($change['old'])."\" new=\"".addslashes($change['new'])."\" />\n";
			}
		}
		echo "	</history>\n";
		echo "   </xml>\n";
		echo "</s>\n";
		exit();

	} else if ($_POST['target'] == 'discussion') {
		// obtain all the Discussion information for this issue
		$gbl_errs['error'] = "The requested discussion records can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Discussion WHERE iid=? ORDER BY created";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$discussion = $stmt->get_result();

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<discussion id='".$_POST['issue']."'>\n";
		while ($disc = $discussion->fetch_assoc()) {
			if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','id','i|'.$disc['creator'])) { exit(); }

				# decrypt the account information
				$salt = file_get_contents('../../denaccess');					# decrypt the users 'personal encryption string' (pes)
				$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields
				if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

				echo "	   <post id='".$disc['id']."' date='".$disc['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['username']."|".$gbl_user['alias']."\">\n";
			} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,UID,'i|'.$disc['creator'])) { exit(); }
				echo "	   <post id='".$disc['id']."' date='".$disc['created']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[USERNAME]."|".$gbl_user[ALIAS]."\">\n";
			}
			echo "		<desc>".safeXML($disc['message'])."</desc>\n";
			if (file_exists("../data/issues/".$_POST['issue']."/Discussion/".$disc['id']))	# https://stackoverflow.com/questions/1086105/get-the-files-inside-a-directory/1086110#1086110
				{ foreach (new FilesystemIterator("../data/issues/".$_POST['issue']."/Discussion/".$disc['id']) as $fileinfo) {echo "		<file>".$fileinfo->getFilename()."</file>\n";} }
			echo "	   </post>\n";
		}
		echo "	</discussion>\n";
		echo "   </xml>\n";
		echo "</s>\n";
		exit();

	} else if ($_POST['target'] == 'engineering') {
		// obtain all the Engineering information for this issue
		$gbl_errs['error'] = "The requested engineering records can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Engineering WHERE iid=? ORDER BY created";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$engineering = $stmt->get_result();

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<engineering id='".$_POST['issue']."'>\n";
		while ($add = $engineering->fetch_assoc()) {
			if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','id','i|'.$add['creator'])) { exit(); }

				# decrypt the account information
				$salt = file_get_contents('../../denaccess');					# decrypt the users 'personal encryption string' (pes)
				$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields
				if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

				echo "	   <post id='".$add['id']."' date='".$add['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['username']."|".$gbl_user['alias']."\">\n";
			} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
				if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,UID,'i|'.$add['creator'])) { exit(); }
				echo "	   <post id='".$add['id']."' date='".$add['created']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[USERNAME]."|".$gbl_user[ALIAS]."\">\n";
			}

			echo "		<desc>".safeXML($add['message'])."</desc>\n";
			if (file_exists("../data/issues/".$_POST['issue']."/Engineering/".$add['id']))
				{ foreach (new FilesystemIterator("../data/issues/".$_POST['issue']."/Engineering/".$add['id']) as $fileinfo) {echo "		<file>".$fileinfo->getFilename()."</file>\n";} }
			echo "	   </post>\n";
		}
		echo "	</engineering>\n";
		echo "   </xml>\n";
		echo "</s>\n";
		exit();

	} else if ($_POST['target'] == 'resolution') {
		// obtain all the resolution information for this issue
		$gbl_errs['error'] = "The requested resolution records can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid=? LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$res = $stmt->get_result()->fetch_assoc();

		$gbl_errs['error'] = "The requested affected items can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Affected WHERE iid=? ORDER BY updated";
		$gbl_info['values'] = 'None';
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$affected = $stmt->get_result();

		$gbl_errs['error'] = "The requested references items can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."References WHERE iid=? ORDER BY updated";
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$references = $stmt->get_result();

		echo "<s>\n";
		echo "   <xml>\n";
		echo "	<summary issue='".$_POST['issue']."'>".safeXML($res['summary'])."</summary>\n";
		echo "	<cause>".safeXML($res['cause'])."</cause>\n";
		echo "	<resolution>\n";
		echo "		<desc>".safeXML($res['resolution'])."</desc>\n";
		if (file_exists("../data/issues/".$_POST['issue']."/Resolution"))
			{ foreach (new FilesystemIterator("../data/issues/".$_POST['issue']."/Resolution") as $fileinfo) {echo "		<file>".$fileinfo->getFilename()."</file>\n";} }
		echo "	</resolution>\n";
		echo "	<workaround>".safeXML($res['workaround'])."</workaround>\n";
		while ($aff = $affected->fetch_assoc()) { echo "	<affected id='".$aff['id']."'>".safeXML($aff['description'])."</affected>\n"; }
		while ($ref = $references->fetch_assoc()) { echo "	<references id='".$ref['id']."' uri='".safeXML($ref['uri'])."'>".safeXML($ref['description'])."</references>\n"; }
		echo "   </xml>\n";
		echo "</s>\n";
		exit();
	}




} else if ($_POST['action'] == 'save') {	# SAVING various information to the database
	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['issue'],20,'^[0-9]*$')) { exit(); }

	// authenticate and validate the user before saving any information
	if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
		if (! loadUser(TIMEOUT,'gbl_user','rw','*',PREFIX.'Accounts','username','s|'.$_POST['username'],'sid','s|'.$_POST['SID'])) { exit(); }

		# decrypt the account information
		$salt = file_get_contents('../../denaccess');						# decrypt the users 'personal encryption string' (pes)
		$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);				# use the 'pes' to decrypt the users account fields
		if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

		# define common values for any encountered errors
		$gbl_info['name']=$gbl_user['first'].' '.$gbl_user['last'];				# define general info for any error generated below
		$gbl_info['contact']=$gbl_user['email'];
		$gbl_info['other']='[Username] '.$gbl_user['username'];
	} else {						# OTHERWISE, we have mapped DB values, so pull the values from that table
		if (! loadUser(TIMEOUT,'gbl_user','rw','*',PREFIX.USERS,USERNAME,'s|'.$_POST['username'],SES,'s|'.$_POST['SID'])) { exit(); }

		# define common values for any encountered errors
		$gbl_info['name']=$gbl_user[FIRST].' '.$gbl_user[LAST];					# define general info for any error generated below
		$gbl_info['contact']=$gbl_user[EMAIL];
		$gbl_info['other']='[Username] '.$gbl_user[USERNAME];
	}

	if ($_POST['target'] == 'details') {
		# validate all submitted data
		if (! validate($_POST['cmbProject'],128,'![=<>]')) { exit(); }
		if (! validate($_POST['txtProjectVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
		if (! validate($_POST['cmbExtension'],128,'![=<>]')) { exit(); }
		if (! validate($_POST['txtExtensionVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
		if (! validate($_POST['cmbDevice'],8,'{Computer|Tablet|Phone|Other|All}')) { exit(); }
		if (! validate($_POST['cmbPlatform'],8,'{Android|BSD|iOS|Linux|MacOS|Windows|Unix|XiniX|Other|All}')) { exit(); }
		if (! validate($_POST['txtEdition'],32,'[^a-zA-Z0-9\-\. ]')) { exit(); }
		if (! validate($_POST['txtOSVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
		if (! validate($_POST['txtKernelVer'],16,'[^a-zA-Z0-9\-\._]')) { exit(); }
		if (! validate($_POST['cmbType'],10,'{Adjustment|Bug|Feature}')) { exit(); }
		if (! validate($_POST['cmbSeverity'],10,'{Trivial|Minor|Mediocre|Major|Critical|Blocker}')) { exit(); }
		if (! validate($_POST['cmbStatus'],11,'{unconfirmed|confirmed|resolved|verified|reopened|duplicate}')) { exit(); }

		// get all the Details for this issue
		$gbl_errs['error'] = "The requested issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE id=? LIMIT 1";
		$gbl_info['values'] = 'None';
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$detail = $stmt->get_result()->fetch_assoc();

		// detect any changed values and update the History table
		$cats = array('Project', 'Project Version', 'Extension', 'Extension Version', 'Device', 'OS', 'OS Edition', 'OS Version', 'Kernel Version', 'Type', 'Status', 'Severity', 'Assigned');
		$form = array('cmbProject', 'txtProjectVer', 'cmbExtension', 'txtExtensionVer', 'cmbDevice', 'cmbPlatform', 'txtEdition', 'txtOSVer', 'txtKernelVer', 'cmbType', 'cmbStatus', 'cmbSeverity', 'hidAssigned');
		$file = array('pid', 'pv', 'eid', 'ev', 'device', 'os', 'oe', 'ov', 'kv', 'type', 'status', 'severity', 'assigned');

		for ($i=0; $i<count($form); $i++) {			# iterate through the array to find changed values
			if ($_POST[$form[$i]] != $detail[$file[$i]]) {	#   when we find a difference, then...
				// update the changed column/field value in the DB
				$gbl_errs['error'] = "The iterated issue history detail can not be updated in the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."Issues SET ".$file[$i]."=?,updated='".$_."' WHERE id=?";
				$gbl_info['values'] = '[s] '.$_POST[$form[$i]].', [i] '.$_POST['issue'];
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('si', $_POST[$form[$i]], $_POST['issue']);
				$stmt->execute();

				$gbl_errs['error'] = "The iterated issue history detail change can not be added to the database.";
				$gbl_info['command'] = "INSERT INTO ".PREFIX."History (iid,category,old,new,creator,created) VALUES ('".$detail['id']."',?,?,?,'".$gbl_user['id']."','".$_."')";
				$gbl_info['values'] = '[s] '.addslashes($cats[$i]).', [s] '.addslashes($detail[$file[$i]]).', [s] '.addslashes($_POST[$form[$i]]);
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('sss', $cats[$i], $detail[$file[$i]], $_POST[$form[$i]]);
				$stmt->execute();
			}
		}

		echo "<s><msg>The changes have been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'discussion') {
		$gbl_errs['error'] = "The discussion of the issue can not be added to the database.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Discussion (disabled,iid,message,creator,created) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."')";
		$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtDiscussion']);
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('is', $_POST['issue'], $_POST['txtDiscussion']);
		$stmt->execute();
		echo "<s><msg>Your post has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'engineering') {
		$gbl_errs['error'] = "The engineering information of the issue can not be added to the database.";
		$gbl_info['command'] = "INSERT INTO ".PREFIX."Engineering (disabled,iid,message,creator,created) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."')";
		$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtEngineering']);
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('is', $_POST['issue'], $_POST['txtEngineering']);
		$stmt->execute();
		echo "<s><msg>Your post has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'summary') {
		// check if the issue already has a resolution record
		$gbl_errs['error'] = "The summary of the issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid=? LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$summary = $stmt->get_result()->fetch_assoc();
		if (! $summary) {
			$gbl_errs['error'] = "The summary of the issue can not be added to the database.";
			$gbl_info['command'] = "INSERT INTO ".PREFIX."Resolution (disabled,iid,summary,creator,created,updater,updated) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."','".$gbl_user['id']."','".$_."')";
			$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtSummary']);
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('is', $_POST['issue'], $_POST['txtSummary']);
			$stmt->execute();
		} else {
			$gbl_errs['error'] = "The summary of the issue can not be updated in the database.";
			$gbl_info['command'] = "UPDATE ".PREFIX."Resolution SET summary=?,updater='".$gbl_user['id']."',updated='".$_."' WHERE iid=?";
			$gbl_info['values'] = '[s] '.addslashes($_POST['txtSummary']).', [i] '.$_POST['issue'];
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('si', $_POST['txtSummary'], $_POST['issue']);
			$stmt->execute();
		}
		echo "<s><msg>The 'Summary' has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'cause') {
		// check if the issue already has a resolution record
		$gbl_errs['error'] = "The cause of the issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid=? LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$cause = $stmt->get_result()->fetch_assoc();
		if (! $cause) {
			$gbl_errs['error'] = "The cause of the issue can not be added to the database.";
			$gbl_info['command'] = "INSERT INTO ".PREFIX."Resolution (disabled,iid,cause,creator,created,updater,updated) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."','".$gbl_user['id']."','".$_."')";
			$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtCause']);
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('is', $_POST['issue'], $_POST['txtCause']);
			$stmt->execute();
		} else {
			$gbl_errs['error'] = "The cause of the issue can not be updated in the database.";
			$gbl_info['command'] = "UPDATE ".PREFIX."Resolution SET cause=?,updater='".$gbl_user['id']."',updated='".$_."' WHERE iid=?";
			$gbl_info['values'] = '[s] '.addslashes($_POST['txtCause']).', [i] '.$_POST['issue'];
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('si', $_POST['txtCause'], $_POST['issue']);
			$stmt->execute();
		}
		echo "<s><msg>The 'Cause' has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'resolution') {
		// check if the issue already has a resolution record
		$gbl_errs['error'] = "The resolution of the issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid=? LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$resolution = $stmt->get_result()->fetch_assoc();
		if (! $resolution) {
			$gbl_errs['error'] = "The resolution of the issue can not be added to the database.";
			$gbl_info['command'] = "INSERT INTO ".PREFIX."Resolution (disabled,iid,resolution,creator,created,updater,updated) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."','".$gbl_user['id']."','".$_."')";
			$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtResolution']);
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('is', $_POST['issue'], $_POST['txtResolution']);
			$stmt->execute();
		} else {
			$gbl_errs['error'] = "The resolution of the issue can not be updated in the database.";
			$gbl_info['command'] = "UPDATE ".PREFIX."Resolution SET resolution=?,updater='".$gbl_user['id']."',updated='".$_."' WHERE iid=?";
			$gbl_info['values'] = '[s] '.addslashes($_POST['txtResolution']).', [i] '.$_POST['issue'];
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('si', $_POST['txtResolution'], $_POST['issue']);
			$stmt->execute();
		}
		echo "<s><msg>The 'Resolution' has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'workaround') {
		// check if the issue already has a resolution record
		$gbl_errs['error'] = "The workaround of the issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid=? LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['issue'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['issue']);
		$stmt->execute();
		$workaround = $stmt->get_result()->fetch_assoc();
		if (! $workaround) {
			$gbl_errs['error'] = "The workaround of the issue can not be added to the database.";
			$gbl_info['command'] = "INSERT INTO ".PREFIX."Resolution (disabled,iid,workaround,creator,created,updater,updated) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."','".$gbl_user['id']."','".$_."')";
			$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($_POST['txtWorkaround']);
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('is', $_POST['issue'], $_POST['txtWorkaround']);
			$stmt->execute();
		} else {
			$gbl_errs['error'] = "The workaround of the issue can not be updated in the database.";
			$gbl_info['command'] = "UPDATE ".PREFIX."Resolution SET workaround=?,updater='".$gbl_user['id']."',updated='".$_."' WHERE iid=?";
			$gbl_info['values'] = '[s] '.addslashes($_POST['txtWorkaround']).', [i] '.$_POST['issue'];
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('si', $_POST['txtWorkaround'], $_POST['issue']);
			$stmt->execute();
		}
		echo "<s><msg>The 'Workaround' has been saved successfully!</msg></s>";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'affected') {
		$XML = '';
		foreach ($_POST as $key => $val) {
			# validate all submitted data
			if (! validate($val,128,'![=<>;]')) { exit(); }

			if (strpos($key, 'txtAffected') !== false) {		# if we've encountered a passed form object that's one of the textboxes, then...
				$id = substr($key, 11);				# isolate just the numeric part of the name
				$gbl_errs['error'] = "The affected item of the issue can not be updated in the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."Affected SET description=?,creator='".$gbl_user['id']."',updated='".$_."' WHERE id=?";
				$gbl_info['values'] = '[s] '.addslashes($val).', [i] '.$id;
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('si', $val, $id);
				$stmt->execute();

			} else if (strpos($key, 'newAffected') !== false) {	# if we've encountered a passed form object that's one of the textboxes, then...
				$gbl_errs['error'] = "The affected item of the issue can not be added to the database.";
				$gbl_info['command'] = "INSERT INTO ".PREFIX."Affected (disabled,iid,description,creator,updated) VALUES ('0',?,?,'".$gbl_user['id']."','".$_."')";
				$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($val);
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('is', $_POST['issue'], $val);
				$stmt->execute();
				$new = $stmt->insert_id;			# store the 'id' of the record that was just created
				$old = substr($key, 11);			# isolate just the numeric part of the name

				$XML .= "	<item old=\"".$old."\" new=\"".$new."\" />\n";
			}
		}
		echo "<s>\n";
		echo "   <msg>The 'Affected' item(s) has been saved successfully!</msg>\n";
		echo "   <xml>\n";
		echo $XML;
		echo "   </xml>\n";
		echo "</s>\n";
		#exit();							  these was removed so followers can be alerted at the bottom


	} else if ($_POST['target'] == 'references') {
		$XML = '';
		foreach ($_POST as $key => $val) {
			if (strpos($key, 'txtReferencesURI') !== false || strpos($key, 'newReferencesURI') !== false) {		# iterate if we've reached a URI textbox
				continue;

			} else if (strpos($key, 'txtReferences') !== false) {	# if we've encountered a passed form object that's one of the textboxes, then...
				# validate all submitted data
				if (! validate($val,128,'![=<>;]')) { exit(); }

				$id = substr($key, 13);				# isolate just the numeric part of the name
				$gbl_errs['error'] = "The reference of the issue can not be updated in the database.";
				$gbl_info['command'] = "UPDATE ".PREFIX."References SET description=?,uri=?,creator='".$gbl_user['id']."',updated='".$_."' WHERE id=?";
				$gbl_info['values'] = '[s] '.addslashes($val).', [s] '.$_POST['txtReferencesURI'.$id].', [i] '.$id;
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('ssi', $val, $_POST['txtReferencesURI'.$id], $id);
				$stmt->execute();

			} else if (strpos($key, 'newReferences') !== false) {	# if we've encountered a passed form object that's one of the textboxes, then...
				# validate all submitted data
				if (! validate($val,128,'[^a-zA-Z0-9%?&\/=:\._\-]')) { exit(); }

				$id = substr($key, 13);				# isolate just the numeric part of the name
				$gbl_errs['error'] = "The reference of the issue can not be added to the database.";
				$gbl_info['command'] = "INSERT INTO ".PREFIX."References (disabled,iid,description,uri,creator,updated) VALUES ('0',?,?,?,'".$gbl_user['id']."','".$_."')";
				$gbl_info['values'] = '[i] '.$_POST['issue'].', [s] '.addslashes($val).', [s] '.$_POST['newReferencesURI'.$id];
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('iss', $_POST['issue'], $val, $_POST['newReferencesURI'.$id]);
				$stmt->execute();
				$new = $stmt->insert_id;			# store the 'id' of the record that was just created
				$old = substr($key, 13);			# isolate just the numeric part of the name

				$XML .= "	<item old=\"".$old."\" new=\"".$new."\" />\n";
			}
		}
		echo "<s>\n";
		echo "   <msg>The 'References' has been saved successfully!</msg>\n";
		echo "   <xml>\n";
		echo $XML;
		echo "   </xml>\n";
		echo "</s>\n";
		#exit();							  these was removed so followers can be alerted at the bottom
	}

	# So that the user does't have to wait while we email all the people following the issue, lets background that task
	# https://stackoverflow.com/questions/45953/php-execute-a-background-process
	# https://stackoverflow.com/questions/7093860/php-shell-exec-vs-exec
	# https://stackoverflow.com/questions/732832/php-exec-vs-system-vs-passthru#21016100
	shell_exec('./tracker.email.php '.$_POST['issue'].' >/dev/null 2>/dev/null &');
	exit();
}

