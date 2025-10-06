// admin.js	Used to store all the javascript code associated with
//		the columns of the admin.html page.
//
// Created	2012-10-04 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019-11-05 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqSettings;				// used to request the "settings" list via AJAX
var reqProjects;				// used to request the "projects" list via AJAX
var reqExtensions;				// used to request the "extensions" list via AJAX

var intProjectID=0;				// stores the selected project's numeric ID	NOTE: 0 indicates no projects have been created!


function initSettings(strAction) {
	switch(strAction) {
		case "req":
			ajax(reqSettings,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=init&target=settings&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initSettings('succ');","initSettings('fail');","initSettings('busy');","initSettings('timeout');","initSettings('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initSettings('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initSettings('req');
			break;
		case "succ":
			var g = XML.getElementsByTagName("general")[0];
			var s = XML.getElementsByTagName("server")[0];
			var t = XML.getElementsByTagName("table")[0];
			var m = XML.getElementsByTagName("mappings")[0];
			var u = XML.getElementsByTagName("user");
			var temp;

			temp=g.getAttribute("noreply").split('|');
			document.getElementById('txtNoReplyName').value = temp[0];
			document.getElementById('txtNoReplyEmail').value = temp[1];
			temp=g.getAttribute("hackers").split('|');
			document.getElementById('txtHackersName').value = temp[0];
			document.getElementById('txtHackersEmail').value = temp[1];
			temp=g.getAttribute("crackers").split('|');
			document.getElementById('txtCrackersName').value = temp[0];
			document.getElementById('txtCrackersEmail').value = temp[1];
			document.getElementById('txtTermsURI').value = g.getAttribute("terms");
			document.getElementById('txtWikiURI').value = g.getAttribute("wiki");
			selListbox('cmbAnonIssues',g.getAttribute("anonymous"));
			selListbox('cmbCaptchas',g.getAttribute("captchas"));
			selListbox('cmbHosted',g.getAttribute("hosted"));

			document.getElementById('txtAppSQLHost').value = s.getAttribute("host");
			document.getElementById('txtAppSQLName').value = s.getAttribute("name");
			document.getElementById('txtAppSQLUserRO').value = s.getAttribute("userRO");
			document.getElementById('txtAppSQLUserRW').value = s.getAttribute("userRW");

			document.getElementById('txtAppSQLPrefix').value = t.getAttribute("prefix");
			document.getElementById('txtAppSQLTable').value = t.getAttribute("name");

			document.getElementById('txtAppSQLFirst').value = m.getAttribute("first");
			document.getElementById('txtAppSQLLast').value = m.getAttribute("last");
			document.getElementById('txtAppSQLAlias').value = m.getAttribute("alias");
			document.getElementById('txtAppSQLUsername').value = m.getAttribute("user");
			document.getElementById('txtAppSQLEmail').value = m.getAttribute("email");
			document.getElementById('txtAppSQLUID').value = m.getAttribute("uid");
			document.getElementById('txtAppSQLSID').value = m.getAttribute("sid");

			for (var i=0; i<u.length; i++)
				{ Add2List('cmbAppAdminUsers', u[i].getAttribute('uid'), u[i].firstChild.data, 1, 1, 0); }

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveSettings(strAction) {
// saves the currently defined settings on the "Settings" column
	switch(strAction) {
		case "req":
			ajax(reqSettings,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=save&target=settings&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formSettings','','','','',"saveSettings('succ');","saveSettings('fail');","saveSettings('busy');","saveSettings('timeout');","saveSettings('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveSettings('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveSettings('req');
			break;
		case "succ":
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function addAdmin(strAction) {
// adds an administrator to the "admin accounts" list
	switch(strAction) {
		case "req":
			ajax(reqSettings,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=add&target=admin&admin='+escape(document.getElementById('txtAppAdminUser').value)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"addAdmin('succ');","addAdmin('fail');","addAdmin('busy');","addAdmin('timeout');","addAdmin('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			addAdmin('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			addAdmin('req');
			break;
		case "succ":
			Add2List('cmbAppAdminUsers',document.getElementById('txtAppAdminUser').value,document.getElementById('txtAppAdminUser').value,1,1,0);
			clearAdminUser();
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function delAdmin(strAction) {
// deletes selected administrators from the "admin accounts" list
	switch(strAction) {
		case "req":
			var objListBox = document.getElementById('cmbAppAdminUsers');
			for (i=0; i<objListBox.options.length; i++)				// construct the user list
				{ if (objListBox.options[i].selected == true && objListBox.options[i].text == document.getElementById('hidUsername').value) {alert("You can not remove yourself as an admin account.");} }

			ajax(reqSettings,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=delete&target=admin&admin='+escape(document.getElementById('cmbAppAdminUsers').options[document.getElementById('cmbAppAdminUsers').selectedIndex].text)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"delAdmin('succ');","delAdmin('fail');","delAdmin('busy');","delAdmin('timeout');","delAdmin('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			delAdmin('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			delAdmin('req');
			break;
		case "succ":
			ListRemove3('cmbAppAdminUsers',0,0,1);
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function initProjects_admin(strAction) {
	switch(strAction) {
		case "req":
			ajax(reqProjects,4,'post',gbl_uriProject+"code/tracker.php",'action=init&target=projects&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initProjects_admin('succ');","initProjects_admin('fail');","initProjects_admin('busy');","initProjects_admin('timeout');","initProjects_admin('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initProjects_admin('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initProjects_admin('req');
			break;
		case "succ":
			var css = "class='lblSelected'";			// add the default styling to the very first item in the list
			var html = '';
			var p = XML.getElementsByTagName("projects").item(0).getElementsByTagName("project");

			html = "<li><span><input type='button' id='btnProjectsAdd' value='+' class='button OEButton' title='Add' onClick=\"addProject('req');\" /><input type='button' id='btnProjectsDel' value='-' class='button OEButton space' title='Delete' onClick=\"delProject('req');\" /></span><h3>Projects</h3>";
			for (var i=0; i<p.length; i++) {
				html += "<li><input type='checkbox' name='chkProj"+p[i].getAttribute("uid")+"' id='chkProj"+p[i].getAttribute("uid")+"' class='checkbox' /><label onClick=\"selProject('req',this,"+p[i].getAttribute("uid")+");\" "+css+">"+p[i].firstChild.data+"</label>";		// document.getElementById('"+p[i].getAttribute("uid")+"').click();
				css = '';					// so that none of the following list items have this formatting
			}

			document.getElementById('ulProjects').innerHTML = html;
			if (html != '') {
				intProjectID=p[0].getAttribute("uid");		// indicate that we have at least one project in the list
				showExtensions('req',p[0].getAttribute("uid"));	// load the extensions for the first project in the list
			}

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function addProject(strAction) {
// adds a project to the "Projects" list
	switch(strAction) {
		case "req":
			var name=prompt("What's the name of the project you would like to add?","");
			if (name == '' || name == null) { return false; }
			ajax(reqProjects,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=new&target=project&project='+escape(name)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"addProject('succ');","addProject('fail');","addProject('busy');","addProject('timeout');","addProject('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			addProject('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			addProject('req');
			break;
		case "succ":
			var temp='';
			var LIs = document.getElementById('ulProjects').getElementsByTagName('li');
			var ul=document.getElementById('ulProjects');
			var li=document.createElement("li");			// create a new <li>

			// traverse the projects list to find the correct place to insert the new project
			for (var i=0; i<LIs.length; i++) {
				// isolate the folder name
				temp=LIs[i].innerHTML.replace(/\<\/label\>/g,'');	// remove the trailing </label> so the below code works correctly
				temp=temp.replace(/\<.+\>/g,'');			// remove everything up to (and including) the beginning '<label>' tag

				// find the point we need to add the new folder and exit this 'for' loop
				if (temp.toLowerCase() > PIPED.toLowerCase()) { break; }
			}

			// add the folder now that we're at the correct placement
			if (i < LIs.length) {
				li.innerHTML="<input type='checkbox' name='chkProj"+DATA['uid']+"' id='chkProj"+DATA['uid']+"' class='checkbox' /><label onClick=\"selProject('req',this,"+DATA['uid']+");\">"+PIPED+"</label>";		// document.getElementById('"+DATA['uid']+"').click();
				ul.insertBefore(li,LIs[i]);				// if we're NOT at the bottom of the list, then insert the new contact above our present location
			} else {
				li.innerHTML="<input type='checkbox' name='chkProj"+DATA['uid']+"' id='chkProj"+DATA['uid']+"' class='checkbox' /><label onClick=\"selProject('req',this,"+DATA['uid']+");\">"+PIPED+"</label>";		// document.getElementById('"+DATA['uid']+"').click();
				ul.appendChild(li);					// otherwise, append the new <li> to the END of the <ul> list
			}
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function delProject(strAction) {
// deletes a project to the "Projects" list
	switch(strAction) {
		case "req":
			if (! confirm("Deleting the selected project(s) will also delete all associated extensions. Do you want to continue?")) { return false; }

			var temp = '';
			var CHKs = document.getElementById('ulProjects').getElementsByTagName('input');
			for (var i=0; i<CHKs.length; i++)					// construct the checked list
				{ if (CHKs[i].checked == true) {temp += CHKs[i].name + '|';} }
			if (temp != '') { temp=temp.substring(0,(temp.length-1)); } else { return false; }		// remove the trailing '|' character -OR- exit this function if nothing was clicked

			ajax(reqProjects,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=delete&target=project&project='+escape(temp)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formProjects','','','','',"delProject('succ');","delProject('fail');","delProject('busy');","delProject('timeout');","delProject('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			delProject('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			delProject('req');
			break;
		case "succ":
			var LIs = document.getElementById('ulProjects').getElementsByTagName('li');
			var ul=document.getElementById('ulProjects');
			var CHKs = document.getElementById('ulProjects').getElementsByTagName('input');
			for (var i=LIs.length-1; i>0; i--)					// construct the checked list
				{ if (CHKs[i+1].checked == true) {ul.removeChild(LIs[i]);} }

			if (LIs.length > 1) {							// if there is at least one project left in the list, then...
				LIs[1].getElementsByTagName('label')[0].click();		//    "click" its label to refresh the extensions being shown
			} else {								// otherwise, there are no projects left in the list, so...
				LIs = document.getElementById('ulExtensions').getElementsByTagName('li');
				for (var i=LIs.length-1; i>0; i--) { ul.removeChild(LIs[i]); }	//    delete all the extensions
			}
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function selProject(strAction,objSelect,intSelect) {
// sets the selection css formatting for the currently clicked project
	switch(strAction) {
		case "req":
			var LBLs = document.getElementById('ulProjects').getElementsByTagName('label');
			for (var i=0; i<LBLs.length; i++)	// remove all the selection css formatting from all the projects in the list
				{ LBLs[i].className = LBLs[i].className.replace(/lblSelected/g, ""); }
			objSelect.className += 'lblSelected';	// now select the label that was clicked
			showExtensions('req',intSelect);	// load the associated extensions for the selected project
			intProjectID=intSelect;			// store the numeric ID of the clicked project
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			selProject('req',objSelect,intSelect);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			selProject('req',objSelect,intSelect);
			break;
		case "succ":
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function showExtensions(strAction,intProject) {
	switch(strAction) {
		case "req":
			document.getElementById('ulExtensions').innerHTML = '';
			ajax(reqExtensions,4,'post',gbl_uriProject+"code/tracker.php",'action=load&target=extensions&project='+intProject+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"showExtensions('succ','"+intProject+"');","showExtensions('fail','"+intProject+"');","showExtensions('busy','"+intProject+"');","showExtensions('timeout','"+intProject+"');","showExtensions('inactive','"+intProject+"');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			showExtensions('req',intProject);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			showExtensions('req',intProject);
			break;
		case "succ":
			var html = '';
			var e = XML.getElementsByTagName("extensions").item(0).getElementsByTagName("extension");

			html = "<li><span><input type='button' id='btnExtensionsAdd' value='+' class='button OEButton' title='Add' onClick=\"addExtensions('req');\" /><input type='button' id='btnExtensionsDel' value='-' class='button OEButton space' title='Delete' onClick=\"delExtensions('req');\" /></span><h3>Extensions</h3>";
			for (var i=0; i<e.length; i++)
				{ html += "<li><input type='checkbox' name='chkExt"+e[i].getAttribute("uid")+"' id='chkExt"+e[i].getAttribute("uid")+"' class='checkbox' /><label onClick=\"document.getElementById('chkExt"+e[i].getAttribute("uid")+"').click();\">"+e[i].firstChild.data+"</label>"; }
			document.getElementById('ulExtensions').innerHTML = "<li>&nbsp;" + html;

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function addExtensions(strAction) {
// adds a extension to the "Extensions" list
	switch(strAction) {
		case "req":
			if (intProjectID == 0) { alert("You must add a project before creating an extension."); return false; }

			var name=prompt("What's the name of the extension you would like to add?","");
			if (name == '' || name == null) { return false; }
			ajax(reqExtensions,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=new&target=extension&extension='+escape(name)+'&project='+intProjectID+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"addExtensions('succ');","addExtensions('fail');","addExtensions('busy');","addExtensions('timeout');","addExtensions('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			addExtensions('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			addExtensions('req');
			break;
		case "succ":
			var temp = '';
			var LIs = document.getElementById('ulExtensions').getElementsByTagName('li');
			var ul=document.getElementById('ulExtensions');
			var li=document.createElement("li");			// create a new <li>

			// traverse the projects list to find the correct place to insert the new project
			for (var i=0; i<LIs.length; i++) {
				// isolate the folder name
				temp=LIs[i].innerHTML.replace(/\<\/label\>/g,'');	// remove the trailing </label> so the below code works correctly
				temp=temp.replace(/\<.+\>/g,'');			// remove everything up to (and including) the beginning '<label>' tag

				// find the point we need to add the new folder and exit this 'for' loop
				if (temp.toLowerCase() > PIPED.toLowerCase()) { break; }
			}

			// add the folder now that we're at the correct placement
			if (i < LIs.length) {
				li.innerHTML="<input type='checkbox' name='chkExt"+DATA['uid']+"' id='chkExt"+DATA['uid']+"' class='checkbox' /><label onClick=document.getElementById('chkExt"+DATA['uid']+"').click();>"+PIPED+"</label>";
				ul.insertBefore(li,LIs[i]);				// if we're NOT at the bottom of the list, then insert the new contact above our present location
			} else {
				li.innerHTML="<input type='checkbox' name='chkExt"+DATA['uid']+"' id='chkExt"+DATA['uid']+"' class='checkbox' /><label onClick=document.getElementById('chkExt"+DATA['uid']+"').click();>"+PIPED+"</label>";
				ul.appendChild(li);					// otherwise, append the new <li> to the END of the <ul> list
			}
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function delExtensions(strAction) {
// deletes a project to the "Projects" list
	switch(strAction) {
		case "req":
			var temp = '';
			var CHKs = document.getElementById('ulExtensions').getElementsByTagName('input');
			for (var i=0; i<CHKs.length; i++)					// construct the checked list
				{ if (CHKs[i].checked == true) {temp += CHKs[i].name + '|';} }
			if (temp != '') { temp=temp.substring(0,(temp.length-1)); } else { return false; }		// remove the trailing '|' character -OR- exit this function if nothing was clicked

			ajax(reqExtensions,4,'post',gbl_uriProject+"code/tracker.admin.php",'action=delete&target=extension&extension='+escape(temp)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formExtensions','','','','',"delExtensions('succ');","delExtensions('fail');","delExtensions('busy');","delExtensions('timeout');","delExtensions('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			delExtensions('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			delExtensions('req');
			break;
		case "succ":
			var LIs = document.getElementById('ulExtensions').getElementsByTagName('li');
			var ul=document.getElementById('ulExtensions');
			var CHKs = document.getElementById('ulExtensions').getElementsByTagName('input');
			for (var i=CHKs.length-1; i>=0; i--)					// construct the checked list
				{ if (CHKs[i].checked == true) {ul.removeChild(LIs[i]);} }
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function clearAdminUser() {
// clears the search results box
	document.getElementById('txtAppAdminUser').value='';
	document.getElementById('hidAppAdminUser').value='0';
	document.getElementById('lstMatches').style.display='none';
}




// AUTO-EXECUTE CALLS UPON THIS FILE BEING LOADED INTO THE DOM				see last answer on http://stackoverflow.com/questions/8586446/dynamically-load-external-javascript-file-and-wait-for-it-to-load-without-usi

initSettings('req');
initProjects_admin('req');

