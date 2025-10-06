#!/usr/bin/php
<?php
# email.php	emails all the users who identified the issue as one they would like to follow
#
# Created	2019/08/19 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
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




# the connect2DB has its own error handling so we don't need to do it here!
if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }

# validate all submitted data
if (! validate($argv[1],20,'^[0-9]*$')) { exit(); }

# define general info for any error generated below
$gbl_info['name']='Anonymous';
$gbl_info['contact']='None';
$gbl_info['other']='None';

# now lets do some work!
$gbl_errs['error'] = "The accounts following the issue can not be found in the database.";
$gbl_info['command'] = "
	SELECT
		 tblAccounts.pes,tblAccounts.alias,tblAccounts.first,tblAccounts.last,tblAccounts.email,tblIssues.title 
	FROM
		 ".PREFIX."Follow tblFollow 
	LEFT JOIN
		 ".PREFIX."Accounts tblAccounts ON tblAccounts.id=tblFollow.account 
	LEFT JOIN
		 ".PREFIX."Issues tblIssues ON tblIssues.id=tblFollow.issue 
	WHERE
		 tblFollow.disabled=0 AND tblFollow.issue=?
";
$gbl_info['values'] = '[i] '.$argv[1];
$stmt = $linkDB->prepare($gbl_info['command']);
$stmt->bind_param('i', $argv[1]);
$stmt->execute();
$contacts = $stmt->get_result();

while ($contact = $contacts->fetch_assoc()) {
	if (USERS == '') {							# if we are NOT using a mapped database column, then...
		# decrypt the account information
		$salt = file_get_contents('../../denaccess');			# decrypt the users 'personal encryption string' (pes)
		$contact['pes'] = Cipher::decrypt($contact['pes'], $salt);	# use the 'pes' to decrypt the users account fields
		if (! is_null($contact['last']) && $contact['last'] != '') { $contact['last'] = Cipher::decrypt($contact['last'], $contact['pes']); }	# NOTE: the "!= ''" is for accounts with a password reset
	}

	if ($contact['first'] != '') { $name = $contact['first']; }
	else if ($contact['alias'] != '') { $name = $contact['alias']; }

	if ($contact['first'] != '' && $contact['last'] != '') { $name .= " ".$contact['last']; }

	sendMail($contact['email'],$name,$gbl_emailNoReply,$gbl_nameNoReply,'!!! Update to Issue !!!',"<html>\n<body topmargin='0' leftmargin='0' marginwidth='0' marginheight='0' offset='0' bgcolor='#ffffff'>\n<table width='100%'>\n<tr>\n<td>&nbsp;</td>\n<td width='500'>\n<img src='".$gbl_uriProject."/home/guest/imgs/email_info.png' border='0' style='float:right; padding-left: 5px;' />\n<h1 style='padding: 50px 0 10px 0; font-size: 32px; font-variant: small-caps; color: #92bfe5;'>".PROJECT."</h1><br />\n<h2 style='margin-bottom: 5px; font: 12pt verdana bold; color: #808080;'>Update to Issue</h2><br />\n<p style='font: 12px/17px verdana; color: #808080; text-align: justify;'>\n".$name.",<br />\n<br />\nThis email is being sent because there has been interaction with our site that is of interest to you. One of the issues that you have selected to follow and is currently opened in our database has received updates! We will include the relevant information below along with a link so you can quickly see these changes.<br />\n<br />\n<u>Date:</u> ".gmdate("Y-m-d H:i:s",time())." GMT<br />\n<u>Site:</u> <a href='".$gbl_uriProject."' target='_new'>".PROJECT."</a><br />\n<u>Issue:</u> ".$argv[1].": ".$contact['title']."<br />\n<br />\n<u>Report:</u> ".$gbl_uriProject."/default.php?report=".$argv[1]."<br />\n<br />\n<br />\nSincerely,<br />\n".PROJECT." Staff\n</p><br />\n</td>\n<td>&nbsp;</td>\n</tr>\n</table>\n</body>\n</html>");
}

?>
