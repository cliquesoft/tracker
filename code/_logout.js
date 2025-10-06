// _logout.js	a standard module that provides the relevant page IO for
//		logging users out of the project.
//
// Created	2012-08-15 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019-11-05 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqLogout;					// used to request the "Logout" content via AJAX

function sendLogout(strAction) {
	switch(strAction) {
		case "req":
			ajax(reqLogout,4,'post',gbl_uriProject+"code/_logout.php",'action=logout&target=username&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"sendLogout('succ');","sendLogout('fail');","sendLogout('busy');","sendLogout('timeout');","sendLogout('inactive');")
			break;

		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			sendLogout('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			sendLogout('req');
			break;
		case "succ":
			// Delete permanent values in hidden objects and/or cookies
			document.getElementById('hidSID').value = '';
			document.getElementById('hidUsername').value = '';
			delCookie('SID','/');
			delCookie('username','/');
			delCookie('first','/');
			delCookie('admin','/');

			// Remove any form objects

			// Make GUI adjustments
// --- APPLICABLE TO THIS PROJECT ONLY ---
			switchBtns('ulButtons_Dashboard');		// remove the 'Create' button

			if (document.getElementById('divAdmin')) {	// if the 'Admin' screen has been opened, close it!
				switchScrn('Admin');			//   switch focus to the 'Admin' taskbar icon
				closeScrn();				//   now close it
			}

			document.getElementById('sStatus_Dashboard').options[0].text = "Login";	// update the 'Status' listbox values to reflect an accurate login state
			document.getElementById('sStatus_Dashboard').options[1].text = "Logged out";

			document.getElementById('liUserAccount').innerHTML = "Guest";

			var Icons = document.getElementById('tblContent').getElementsByTagName('img');
			for (var i=0; i<Icons.length; i++) { Icons[i].className = ''; }		// upon logging out, all 'following' issues are reset
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			document.getElementById('sStatus_Dashboard').selectedIndex = 0;
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}

