<?php
# article.php	provides the relevant page IO for navigation of the system
#
# Created	2019/07/22 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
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

header('Content-Type: text/xml; charset=utf-8');
echo "<?xml version='1.0' encoding='UTF-8'?>\n";




if ($_POST['action'] == 'init' || $_POST['action'] == 'load') {		# INITIALIZING or LOADING various data
	# NOTE: we don't need to call loadUser since this information is already provided to ALL users
	if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }	# the connect2DB has its own error handling so we don't need to do it here!

	# validate all submitted data
	if (! validate($_POST['SID'],40,'[^a-zA-Z0-9]')) { exit(); }
	if (! validate($_POST['username'],32,'[^a-zA-Z0-9_\-]')) { exit(); }
	if (! validate($_POST['type'],6,'{kb|report}')) { exit(); }
	if (! validate($_POST['article'],20,'^[0-9]*$')) { exit(); }

	if ($_POST['target'] == 'article') {
		$gbl_info['name']='Anonymous';				# define general info for any error generated below
		$gbl_info['contact']='None';
		$gbl_info['other']='None';

		$gbl_errs['error'] = "The requested issue can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Issues WHERE id=? AND disabled='0' LIMIT 1";
		$gbl_info['values'] = '[i] '.$_POST['article'];
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('i', $_POST['article']);
		$stmt->execute();
		$detail = $stmt->get_result()->fetch_assoc();
		#$stmt->close();

		# NOTE: there is no reason to use a prepared statement since this value is pulled from the database, not supplied via the user
		$gbl_errs['error'] = "The requested project can not be found in the database.";
		$gbl_info['command'] = "SELECT name FROM ".PREFIX."Projects WHERE id='".$detail['pid']."' AND disabled='0' LIMIT 1";
		$gbl_info['values'] = 'None';
		$stmt = $linkDB->query($gbl_info['command']);
		$project = $stmt->fetch_assoc();

		$gbl_errs['error'] = "The requested extension can not be found in the database.";
		$gbl_info['command'] = "SELECT name FROM ".PREFIX."Extensions WHERE id='".$detail['eid']."' AND disabled='0' LIMIT 1";
		$stmt = $linkDB->query($gbl_info['command']);
		$extension = $stmt->fetch_assoc();

		$gbl_errs['error'] = "The requested resolution can not be found in the database.";
		$gbl_info['command'] = "SELECT * FROM ".PREFIX."Resolution WHERE iid='".$detail['id']."' AND disabled='0' LIMIT 1";
		$stmt = $linkDB->query($gbl_info['command']);
		$kb = $stmt->fetch_assoc();

		$gbl_errs['error'] = "The requested affected items can not be found in the database.";
		$gbl_info['command'] = "SELECT id,description FROM ".PREFIX."Affected WHERE iid='".$detail['id']."' AND disabled='0'";
		$AFFECTED = $linkDB->query($gbl_info['command']);

		$gbl_errs['error'] = "The requested references items can not be found in the database.";
		$gbl_info['command'] = "SELECT id,description,uri FROM ".PREFIX."References WHERE iid='".$detail['id']."' AND disabled='0'";
		$REFERENCES = $linkDB->query($gbl_info['command']);

		if ($_POST['type'] == 'report') {
			$gbl_errs['error'] = "The requested discussion can not be found in the database.";
			$gbl_info['command'] = "SELECT * FROM ".PREFIX."Discussion WHERE iid='".$detail['id']."' ORDER BY created";
			$discussion = $linkDB->query($gbl_info['command']);

			$gbl_errs['error'] = "The requested engineering conversation can not be found in the database.";
			$gbl_info['command'] = "SELECT * FROM ".PREFIX."Engineering WHERE iid='".$detail['id']."' ORDER BY created";
			$engineering = $linkDB->query($gbl_info['command']);

// VER2 - we should be able to add this to chamelon because the field names will be known here and can be passed to the UI
//			$history = mysqli_query($linkDB,"SELECT * FROM ".PREFIX."History WHERE iid='".$_POST['article']."' ORDER BY created");
		}

		# obtain the various names for the article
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

		if ($kb['creator'] == 0) {
			$creator = 'Unassigned';
		} else {
			$gbl_errs['error'] = "The requested account alias (creator) can not be found in the database.";
			if (USERS == '')			# IF we need to access the native Tracker DB table, then...
				{ $gbl_info['command'] = "SELECT alias FROM ".PREFIX."Accounts WHERE id='".$kb['creator']."' LIMIT 1"; }
			else
				{ $gbl_info['command'] = "SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$kb['creator']."' LIMIT 1"; }
			$stmt = $linkDB->query($gbl_info['command']);
			$Creator = $stmt->fetch_assoc();
			if (USERS == '')
				{ if ($Creator['alias'] == '') { $creator = 'Unspecified'; } else { $creator = $Creator['alias']; } }
			else
				{ if ($Creator[ALIAS] == '') { $creator = 'Unspecified'; } else { $creator = $Creator[ALIAS]; } }
		}

		if ($kb['updater'] == 0) {
			$updater = 'Unassigned';
		} else {
			$gbl_errs['error'] = "The requested account alias (updater) can not be found in the database.";
			if (USERS == '')			# IF we need to access the native Tracker DB table, then...
				{ $gbl_info['command'] = "SELECT alias FROM ".PREFIX."Accounts WHERE id='".$kb['updater']."' LIMIT 1"; }
			else
				{ $gbl_info['command'] = "SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$kb['updater']."' LIMIT 1"; }
			$stmt = $linkDB->query($gbl_info['command']);
			$Updater = $stmt->fetch_assoc();
			if (USERS == '')
				{ if ($Updater['alias'] == '') { $updater = 'Unspecified'; } else { $updater = $Updater['alias']; } }
			else
				{ if ($Updater[ALIAS] == '') { $updater = 'Unspecified'; } else { $updater = $Updater[ALIAS]; } }
		}

		$XML =	"<s>\n";
		$XML .=	"   <xml>\n";
		$XML .=	"	<details uid='".$detail['id']."' project=\"".$detail['pid']."|".addslashes($project['name'])."\" pv='".$detail['pv']."' extension=\"".$detail['eid']."|".addslashes($extension['name'])."\" ev='".$detail['ev']."' device='".$detail['device']."' os='".$detail['os']."' oe='".$detail['oe']."' ov='".$detail['ov']."' kv='".$detail['kv']."' type='".$detail['type']."' status='".$detail['status']."' severity='".$detail['severity']."' assigned=\"".$detail['assigned']."|".addslashes($assigned)."\">".$detail['title']."</details>\n";
		$XML .=	"	<kb creator=\"".$kb['creator']."|".addslashes($creator)."\" created='".$kb['created']."' updater=\"".$kb['updater']."|".addslashes($updater)."\" updated='".$kb['updated']."'>\n";
		$XML .=	"		<summary>".safeXML($kb['summary'])."</summary>\n";
		$XML .=	"		<cause>".safeXML($kb['cause'])."</cause>\n";
		$XML .=	"		<resolution id='".$_POST['article']."'>\n";
		$XML .= "			<desc>".safeXML($kb['resolution'])."</desc>\n";
		if (file_exists("../data/issues/".$_POST['article']."/Resolution"))
			{ foreach (new FilesystemIterator("../data/issues/".$_POST['article']."/Resolution") as $fileinfo) {$XML .= "			<file>".$fileinfo->getFilename()."</file>\n";} }
		$XML .= "		</resolution>\n";
		$XML .=	"		<workaround>".safeXML($kb['workaround'])."</workaround>\n";
		while ($affected = $AFFECTED->fetch_assoc())
			{ $XML .= "		<affected id='".$affected['id']."'>".safeXML($affected['description'])."</affected>\n"; }
		while ($references = $REFERENCES->fetch_assoc())
			{ $XML .= "		<references id='".$references['id']."' uri='".$references['uri']."'>".safeXML($references['description'])."</references>\n"; }
		$XML .=	"	</kb>\n";

		if ($_POST['type'] == 'report') {
			$XML .=	"	<discussion id='".$_POST['article']."'>\n";
			while ($disc = $discussion->fetch_assoc()) {
				if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
					if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','id','i|'.$disc['creator'])) { exit(); }

					# decrypt the account information
					$salt = file_get_contents('../../denaccess');					# decrypt the users 'personal encryption string' (pes)
					$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields
					if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

					$XML .=	"	   <post id='".$disc['id']."' date='".$disc['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['alias']."\">\n";
				} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
					if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,UID,'i|'.$disc['creator'])) { exit(); }

					$XML .=	"	   <post id='".$disc['id']."' date='".$disc['created']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[ALIAS]."\">\n";
				}
				$XML .=	"		<desc>".safeXML($disc['message'])."</desc>\n";
				if (file_exists("../data/issues/".$_POST['article']."/Discussion/".$disc['id']))	# https://stackoverflow.com/questions/1086105/get-the-files-inside-a-directory/1086110#1086110
					{ foreach (new FilesystemIterator("../data/issues/".$_POST['article']."/Discussion/".$disc['id']) as $fileinfo) {$XML .= "		<file>".$fileinfo->getFilename()."</file>\n";} }
				$XML .=	"	   </post>\n";
			}
			$XML .=	"	</discussion>\n";

			$XML .=	"	<engineering issue='".$detail['id']."'>\n";
			while ($eng = $engineering->fetch_assoc()) {
				// obtain all the associated resolution files for this issue
				if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
					if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.'Accounts','id','i|'.$eng['creator'])) { exit(); }

					$XML .=	"	   <post id='".$eng['id']."' date='".$eng['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['username']."\">\n";
				} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
					if (! loadUser(TIMEOUT,'gbl_user','ro','*',PREFIX.USERS,UID,'i|'.$eng['creator'])) { exit(); }

					$XML .=	"	   <post id='".$eng['id']."' date='".$eng['created']."' by=\"".$gbl_user[UID]."|".$gbl_user[FIRST]."|".$gbl_user[LAST]."|".$gbl_user[USERNAME]."\">\n";
				}
				$XML .=	"		<desc>".safeXML($eng['message'])."</desc>\n";
				if (file_exists("../data/issues/".$_POST['article']."/Engineering/".$eng['id']))	# https://stackoverflow.com/questions/1086105/get-the-files-inside-a-directory/1086110#1086110
					{ foreach (new FilesystemIterator("../data/issues/".$_POST['article']."/Engineering/".$eng['id']) as $fileinfo) {$XML .= "		<file>".$fileinfo->getFilename()."</file>\n";} }
				$XML .=	"	   </post>\n";
			}
			$XML .=	"	</engineering>\n";

# VER2 - update all the syntax in here to use OOP style programming and new function names (e.g. loadUser)
if (1 == 0) {
			echo "	<history>\n";
			while ($change = mysqli_fetch_assoc($history)) {
				if (USERS == '') {				# IF we need to access the native Tracker DB table, then...
					if (! procSQLReq('ro','gbl_user','x',PREFIX.'Accounts','id',$change['creator'],'','',0,"","")) { exit(); }

					# decrypt the account information
					$salt = file_get_contents('../../denaccess');					# decrypt the users 'personal encryption string' (pes)
					$gbl_user['pes'] = Cipher::decrypt($gbl_user['pes'], $salt);			# use the 'pes' to decrypt the users account fields
					if (! is_null($gbl_user['last']) && $gbl_user['last'] != '') { $gbl_user['last'] = Cipher::decrypt($gbl_user['last'], $gbl_user['pes']); }		# NOTE: the "!= ''" is for accounts with a password reset

					# we have to process the 'Assigned' value specifically so we show the names instead of database 'id' values
					if ($change['category'] == 'Assigned') {
						$OLD = mysqli_query($linkDB,"SELECT alias FROM ".PREFIX."Accounts WHERE id='".$change['old']."' LIMIT 1");
						if (! $OLD || $change['old'] == 0) {
							$change['old'] = 'Unassigned';
						} else {
							$old = mysqli_fetch_assoc($OLD);
							if ($old['alias'] == '') { $change['old'] = 'Unspecified'; } else { $change['old'] = $old['alias']; }
						}

						$NEW = mysqli_query($linkDB,"SELECT alias FROM ".PREFIX."Accounts WHERE id='".$change['new']."' LIMIT 1");
						if (! $NEW || $change['new'] == 0) {
							$change['new'] = 'Unassigned';
						} else {
							$new = mysqli_fetch_assoc($NEW);
							if ($new['alias'] == '') { $change['new'] = 'Unspecified'; } else { $change['new'] = $new['alias']; }
						}
					}

					echo "	   <change date='".$change['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user['alias']."\" cat='".$change['category']."' old=\"".addslashes($change['old'])."\" new=\"".addslashes($change['new'])."\" />\n";
				} else {					# OTHERWISE, we have mapped DB values, so pull the values from that table
					if (! procSQLReq('ro','gbl_user','x',PREFIX.USERS,UID,$change['creator'],'','',0,"","")) { exit(); }

					# we have to process the 'Assigned' value specifically so we show the names instead of database 'id' values
					if ($change['category'] == 'Assigned') {
						$OLD = mysqli_query($linkDB,"SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$change['old']."' LIMIT 1");
						if (! $OLD) {
							$change['old'] = 'Unassigned';
						} else {
							$old = mysqli_fetch_assoc($OLD);
							if ($old[ALIAS] == '') { $change['old'] = 'Unspecified'; } else { $change['old'] = $old['alias']; }
						}

						$NEW = mysqli_query($linkDB,"SELECT ".ALIAS." FROM ".PREFIX.USERS." WHERE ".UID."='".$change['new']."' LIMIT 1");
						if (! $NEW) {
							$change['new'] = 'Unassigned';
						} else {
							$new = mysqli_fetch_assoc($NEW);
							if ($new[ALIAS] == '') { $change['new'] = 'Unspecified'; } else { $change['new'] = $new[ALIAS]; }
						}
					}

					echo "	   <change date='".$change['created']."' by=\"".$gbl_user['id']."|".$gbl_user['first']."|".$gbl_user['last']."|".$gbl_user[ALIAS]."\" cat='".$change['category']."' old=\"".addslashes($change['old'])."\" new=\"".addslashes($change['new'])."\" />\n";
				}
			}
			echo "	</history>\n";
}

		}

		$XML .=	"   </xml>\n";
		$XML .=	"</s>\n";

		echo $XML;
		exit();
	}




} else {

	echo "<f><msg>We have a problem!</msg></f>";

}
?>

