<?php
# _search.php	a standard module that provides the relevant page IO for
#		live (Google-style) matching results when typing in a value.
#
# Created	2019/07/18 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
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
echo "<?xml version='1.0' encoding='UTF-8'?>";




if ($_POST['action'] == 'search') {				# search the DB and return matching results
	if ($_POST['target'] == 'Accounts') {
		# NOTE: we don't need to call loadUser since this information is already provided to ALL users
		if (! connect2DB(DBHOST,DBNAME,DBUNRO,DBPWRO)) { exit(); }	# the connect2DB has its own error handling so we don't need to do it here!

		$RESULTS = '';

		# first we need to verify the submitted 'table' value is not SQL injection by making sure it exists in the database (since we can't prepare a statement with a variable table name)
		$gbl_errs['error'] = "The SQL table to query can not be found in the database.";
		$gbl_info['command'] = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME=?";					# https://stackoverflow.com/questions/15815233/php-show-tables-mysqli-query-not-working
		$stmt = $linkDB->prepare($gbl_info['command']);
		$stmt->bind_param('s', $table);
		$table = PREFIX.$_POST['target'];
		$stmt->execute();
		$tables = $stmt->get_result();
		$tables->fetch_object();
		if ($tables->num_rows > 0) {					# if the table exists, then...
			# next we need to verify the submitted 'key' value is not SQL injection by making sure it exists in the database (since we can't prepare a statement with a variable column name)
			$gbl_errs['error'] = "The requested search terms can not be found in the database.";
			$gbl_info['command'] = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME=? AND COLUMN_NAME=?";	# https://stackoverflow.com/questions/1526688/get-table-column-names-in-mysql
			$gbl_info['values'] = '[s] '.$table;
			$stmt = $linkDB->prepare($gbl_info['command']);
			$stmt->bind_param('ss', $table, $column);
			$column = $_POST['key'];
			$stmt->execute();
			$columns = $stmt->get_result();
			if ($columns->num_rows > 0) {				# if the column exists, then...
				$gbl_errs['error'] = "The requested search terms can not be found in the database.";
				$gbl_info['command'] = "SELECT * FROM ".$table." WHERE ".$_POST['key']." LIKE ? GROUP BY ".$_POST['key'];	# we can now add in the submitted values here in the query without fear of SQL injection
				$gbl_info['values'] = '[s] '.$_POST['value'];
				$stmt = $linkDB->prepare($gbl_info['command']);
				$stmt->bind_param('s', $value);
				$value = '%'.$_POST['value'].'%';
				$stmt->execute();
				$results = $stmt->get_result();
				while ($result = $results->fetch_assoc()) { $RESULTS .= "	   <result id='".$result['id']."'>".$result[$_POST['key']]."</result>\n"; }
			}
		}

		echo "<s>";
		echo "   <xml>";
		echo "	<results>";
		echo $RESULTS;
		echo "	</results>";
		echo "   </xml>";
		echo "</s>";
	}
	exit();

} else {

	echo "<f><msg>Something went terribly wrong!</msg></f>";
	exit();
}

