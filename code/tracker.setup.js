// setup.js	Used to store all the javascript code associated with
//		any particular "issue" associated with a project.
//
// Created	2015/03/04 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019/11/23 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqInstall;


function install(strAction) {
// checks all the values and sends the request to the server to install the software!
	if (strAction != 'req')				// hide the overlay for any action other than 'req'
		{ document.getElementById('divOverlay').style.display = 'none'; }
	
	switch(strAction) {
		case "req":
// REMOVED 2019/11/12 - this is going to be re-worked on the next version
//			if (! document.getElementById('chkPreinstalled').checked) {		// if the configuration files are NOT present from a prior install, then check the proper values have been filled out!
				if (document.getElementById('txtNoReplyName').value == '') { alert("Before the software can be installed, you must supply a 'No Reply Name' value."); return false; }
				if (document.getElementById('txtNoReplyEmail').value == '') { alert("Before the software can be installed, you must supply a 'No Reply Email' value."); return false; }
				if (document.getElementById('txtHackersName').value == '') { alert("Before the software can be installed, you must supply a 'Hackers Name' value."); return false; }
				if (document.getElementById('txtHackersEmail').value == '') { alert("Before the software can be installed, you must supply a 'Hackers Email' value."); return false; }
				if (document.getElementById('txtCrackersName').value == '') { alert("Before the software can be installed, you must supply a 'Crackers Name' value."); return false; }
				if (document.getElementById('txtCrackersEmail').value == '') { alert("Before the software can be installed, you must supply a 'Crackers Email' value."); return false; }

				//if (document.getElementById('txtTermsURI').value == '') { alert(""); return false; }
				//if (document.getElementById('txtWikiURI').value == '') { alert(""); return false; }

				if (document.getElementById('txtAppSQLHost').value == '') { alert("Before the software can be installed, you must supply a 'SQL Host' value."); return false; }
				if (document.getElementById('txtAppSQLName').value == '') { alert("Before the software can be installed, you must supply a 'SQL Database' value."); return false; }
				if (document.getElementById('txtAppSQLUserRO').value == '') { alert("Before the software can be installed, you must supply a 'SQL Username (RO)' value."); return false; }
				if (document.getElementById('txtAppSQLPassRO').value == '') { alert("Before the software can be installed, you must supply a 'SQL Password (RO)' value."); return false; }
				if (document.getElementById('txtAppSQLUserRW').value == '') { alert("Before the software can be installed, you must supply a 'SQL Username (RW)' value."); return false; }
				if (document.getElementById('txtAppSQLPassRW').value == '') { alert("Before the software can be installed, you must supply a 'SQL Password (RW)' value."); return false; }

				//if (document.getElementById('txtAppSQLPrefix').value == '') { alert(""); return false; }
				//if (document.getElementById('txtAppSQLTable').value == '') { alert(""); return false; }

// REMOVED 2019/11/23 - in the event the user initially specified a table value, then erased it with one or more associated textbox values entered
				// if the user is trying to map fields without specifying the table name, then...
				//if (document.getElementById('txtAppSQLTable').value == '') {
				//	if (document.getElementById('txtAppSQLFirst').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'First Name' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLLast').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'Last Name' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLAlias').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'Alias' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLUsername').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'Username' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLEmail').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'Email' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLUID').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'User ID' value to work."); return false; }
				//	if (document.getElementById('txtAppSQLSID').value != '') { alert("You must specify a 'SQL User Table' value in order for the mapped 'Session ID' value to work."); return false; }
				//}
				// if the user is trying to specifying the table name without mapping fields, then...
				if (document.getElementById('txtAppSQLTable').value != '') {
					if (document.getElementById('txtAppSQLFirst').value == '') { alert("You must specify a mapped 'First Name' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLLast').value == '') { alert("You must specify a mapped 'Last Name' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLAlias').value == '') { alert("You must specify a mapped 'Alias' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLUsername').value == '') { alert("You must specify a mapped 'Username' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLEmail').value == '') { alert("You must specify a mapped 'Email' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLUID').value == '') { alert("You must specify a mapped 'User ID' value when using a 'SQL User Table' value."); return false; }
					if (document.getElementById('txtAppSQLSID').value == '') { alert("You must specify a mapped 'Session ID' value when using a 'SQL User Table' value."); return false; }
				}
//			}

			// show the overlay to indicate we are processing the install...
			document.getElementById('divOverlay').style.display = 'block';

			ajax(reqInstall,4,'post',gbl_uriProject+"code/tracker.setup.php",'action=install&target=software','formInstall','','btnInstall','','',"install('succ');","install('fail');","install('busy');","install('timeout');","install('inactive');");
			break;

		case "check":
			var disabled = true;
			var elements = new Array('txtAppSQLFirst','txtAppSQLLast','txtAppSQLAlias','txtAppSQLUsername','txtAppSQLEmail','txtAppSQLUID','txtAppSQLSID');

			if (document.getElementById('txtAppSQLTable').value != '') { disabled = false; } else { disabled = true; }
			for (elm in elements) {						// for each element, update its 'disabled' status and css classes
				document.getElementById(elements[elm]).disabled = disabled;

				if (disabled)
					{ document.getElementById(elements[elm]).className += ' disabled'; }
				else
					{ document.getElementById(elements[elm]).className = document.getElementById(elements[elm]).className.replace(/\s*disabled/g,''); }
			}
			break;


		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			install('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			install('req');
			break;
		case "succ":
			alert("Your software has been installed successfully!");

			if (DATA['hosted'] != 'false' && DATA['hosted'] != '0') {		// if the software is being hosted, then....
				alert("Please check your email for the website address and login information to access your account.");
				window.location.href = DATA['URI'];
			} else { window.location.reload(); }					// otherwise it's a single instance, so just refresh the page
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}
