// tracker.js	Used to store all the javascript code associated with
//		the GLOBAL IO section functionality.
//
// Created	2013/10/15 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019/11/25 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




function pad(num, size)
   { return (Math.pow(10, size) + ~~num).toString().substring( 1 ); }




var reqProject;					// used to request the "project" issues via AJAX
var reqExtensions;				// used to request the "Details" content via AJAX
var reqIO;


function initProjects(strAction) {
// fills out the projects list listbox values
   switch(strAction) {
	case "req":
		ajax(reqProject,4,'post',gbl_uriProject+"code/tracker.php",'action=init&target=projects&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initProjects('succ');","initProjects('fail');","initProjects('busy');","initProjects('timeout');","initProjects('inactive');");
		break;
	case "busy":
		if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
		initProjects('req');
		break;
	case "timeout":
		if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
		initProjects('req');
		break;
	case "succ":
		var p = XML.getElementsByTagName("projects").item(0).getElementsByTagName("project");

		for (var i=0; i<p.length; i++)
			{ Add2List('cmbProjects',p[i].getAttribute("uid"),p[i].firstChild.data,1,1,0); }

		if (document.getElementById('cmbProjects').options.length > 0)
			{ loadIssues('req',document.getElementById('cmbProjects').options[0].value); }

		break;
	case "fail":
		// no reason to display anything because the server-side script will handle the message
		break;
	case "inactive":
		// no reason to display anything because this section isn't applicable to this function
		break;
   }
}


function loadIssues(strAction,intProject) {
// loads all the issues associated with whichever project is selected in the projects list listbox
   switch(strAction) {
	case "req":
		document.getElementById('tblContent').innerHTML = '';
		ajax(reqProject,4,'post',gbl_uriProject+"code/tracker.php",'action=load&target=issues&project='+escape(intProject)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','tblContent','',"loadIssues('succ','"+intProject+"');","loadIssues('fail','"+intProject+"');","loadIssues('busy','"+intProject+"');","loadIssues('timeout','"+intProject+"');","loadIssues('inactive','"+intProject+"');");
		break;
	case "busy":
		if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
		loadIssues('req',intProject);
		break;
	case "timeout":
		if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
		loadIssues('req',intProject);
		break;
	case "succ":
		var html = '';
		var i = XML.getElementsByTagName("issues").item(0).getElementsByTagName("issue");
		var aryBy = new Array();

// UPDATED 2015/04/25 - we needed to upgrade to the two-table approach below so that the header can remain visible
//		html = "<tr><th class='tdCol1'>Issue</th><th class='tdCol2'>Severity</th><th class='tdCol3'>Created</th><th class='tdCol4'>Updated</th><th class='tdCol5'>Updated By</th><th class='tdCol6'>Title</th></tr>";
		for (var j=0; j<i.length; j++) {
			aryBy = i[j].getAttribute("by").split("|");
			html += "<tr onClick=\"window.open('default.php?p=tracker.issue.html&i="+i[j].getAttribute("uid")+"','_blank');\"><td class='tdCol1'><label>"+pad(i[j].getAttribute("uid"), 5)+"</label></td><td class='tdCol2 "+i[j].getAttribute("severity").toLowerCase()+"'>"+i[j].getAttribute("severity").toLowerCase()+"</td><td class='tdCol3'>"+i[j].getAttribute("created").substr(0,10)+"</td><td class='tdCol4'>"+i[j].getAttribute("updated").substr(0,10)+"</td><td class='tdCol5'>"+aryBy[1]+"</td><td class='tdCol6'>"+i[j].firstChild.data+"</td><td class='tdCol7'><img src='home/"+gbl_nameUser+"/imgs/tracker.follow.png' class='"+(i[j].getAttribute('followed')==1 ? 'following' : '')+"' onClick=\"if(event.stopPropagation){event.stopPropagation();} event.cancelBubble=true; followIssue('req',"+i[j].getAttribute("uid")+",this);\" title='Follow this issue' /></td></tr>";
// ALT - to use first and last name instead of alias, use the following line
//			html += "<tr onClick=\"gbl_Issue="+i[j].getAttribute("uid")+"; window.open('default.php?p=tracker.issue.html','_blank');\"><td class='tdCol1'><label>"+pad(i[j].getAttribute("uid"), 5)+"</label></td><td class='tdCol2 "+i[j].getAttribute("severity")+"'>"+i[j].getAttribute("severity")+"</td><td class='tdCol3'>"+i[j].getAttribute("created").substr(0,10)+"</td><td class='tdCol4'>"+i[j].getAttribute("updated").substr(0,10)+"</td><td class='tdCol5'>"+aryBy[1]+" "+aryBy[2]+"</td><td class='tdCol6'>"+i[j].firstChild.data+"</td></tr>";
		}

		document.getElementById('tblContent').innerHTML = html;

		break;
	case "fail":
		// no reason to display anything because the server-side script will handle the message
		break;
	case "inactive":
		// no reason to display anything because this section isn't applicable to this function
		break;
   }
}


function createIssue(strAction) {
// creates a new issue in the database
   switch(strAction) {
	case "show":
		var HTML = "<div id='divPopupClose' onClick=\"togglePopup('hide');\">&times;</div>" +
			"<h3>&nbsp;Create New Issue&nbsp;</h3>" +
			"<div class='divBody'>" +
			"	<p>" +
			"		To create a new issue, fill out as many fields below as you can and click the 'Save' button." +
			"	</p>" +
			"	<form action='' id='formDetails'>" +
			"	<ul>" +
			"		<li><label>Type</label><select id='cmbType' size='1' class='listbox OFListbox'>" +
			"			<option value='Adjustment'>Adjustment</option>" +
			"			<option value='Bug'>Bug</option>" +
			"			<option value='Feature'>Feature Request</option>" +
			"		    </select>" +
			"		<li><label>Severity</label><select id='cmbSeverity' size='1' class='listbox OFListbox'>" +
			"			<option value='Trivial'>Trivial</option>" +
			"			<option value='Minor'>Minor</option>" +
			"			<option value='Mediocre'>Mediocre</option>" +
			"			<option value='Major'>Major</option>" +
			"			<option value='Critical'>Critical</option>" +
			"			<option value='Blocker'>Blocker</option>" +
			"		    </select>" +
			"		<li><label>Title</label><input type='textbox' id='txtTitle' value='' maxlength='128' class='textbox OFTextbox' />" +	// NOTE: we don't check for characters here so the user can input anything
			"		<li>&nbsp;" +
			"		<li><label>Project</label><select id='cmbProject' size='1' class='listbox OFListbox' onChange=\"loadExtensions('req',this.options[this.selectedIndex].value,0);\"></select>" +
			"		<li class='liSub' style='padding-left: 12px; color: #aaa;'><label>Version</label><input type='textbox' id='txtProjectVer' value='' maxlength='16' class='textbox OFTextbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9\\._\\-]','Project Version',1);\" />" +
			"		<li><label>Extension</label><select id='cmbExtension' size='1' class='listbox OFListbox'></select>" +
			"		<li class='liSub' style='padding-left: 12px; color: #aaa;'><label>Version</label><input type='textbox' id='txtExtensionVer' value='' maxlength='16' class='textbox OFTextbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9\\._\\-]','Extension Version',1);\" />" +
			"		<li>&nbsp;" +
			"		<li><label>Device</label><select id='cmbDevice' size='1' class='listbox OFListbox'>" +
			"			<option value='Computer'>Computer</option>" +
			"			<option value='Tablet'>Tablet</option>" +
			"			<option value='Phone'>Smartphone</option>" +
			"			<option value='Other'>Other</option>" +
			"			<option value='All'>All</option>" +
			"		    </select>" +
			"		<li><label>Platform</label><select id='cmbPlatform' size='1' class='listbox OFListbox'>" +
			"			<option value='Android'>Android</option>" +
			"			<option value='BSD'>BSD</option>" +
			"			<option value='iOS'>iOS</option>" +
			"			<option value='Linux'>Linux</option>" +
			"			<option value='MacOS'>MacOS</option>" +
			"			<option value='Windows'>Windows</option>" +
			"			<option value='Unix'>Unix</option>" +
			"			<option value='XiniX'>XiniX</option>" +
			"			<option value='Other'>Other</option>" +
			"			<option value='All'>All</option>" +
			"		    </select>" +
			"		<li class='liSub' style='padding-left: 12px; color: #aaa;'><label>Version</label><input type='textbox' id='txtPlatformVer' value='' maxlength='16' class='textbox OFTextbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9\\._\\-]','Platform Version',1);\" />" +
			"		<li class='liSub' style='padding-left: 12px; color: #aaa;'><label>Edition</label><input type='textbox' id='txtEdition' value='' maxlength='32' class='textbox OFTextbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9 \\.\\-]','Edition',1);\" />" +
			"		<li><label>Kernel Version</label><input type='textbox' id='txtKernelVer' value='' maxlength='16' class='textbox OFTextbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9\\._\\-]','Kernel Version',1);\" />";
		if (CAPTCHAS) {
			HTML += "		<li><label>Captcha</label><input type='textbox' id='txtCaptcha' placeholder='Captcha' class='textbox' autocomplete='off' onBlur=\"validate(this,null,'[^a-zA-Z \\-]','Captcha',1);\" /><img src='home/"+gbl_nameUser+"/imgs/refresh.png' id='imgCaptcha' onclick=\"reCaptcha('');\" title=\"Refresh the captcha image\" />" +
				"		<li><img src='' id='captcha' />";
		}

		HTML +=	"	</ul>" +
			"	</form>" +
			"</div>" +
			"<div class='divButtons'>" +
			"	<input type='button' id='btnCreate' value='Create' class='button' onClick=\"createIssue('req');\" /><input type='button' id='btnCancel' value='Cancel' class='button space' onClick=\"togglePopup('hide');\" />" +
			"</div>";

		togglePopup('show');
		document.getElementById('divPopup').innerHTML = HTML;

		if (CAPTCHAS) { reCaptcha(''); }

		// add each project to the listbox
		for (var i=0; i<document.getElementById('cmbProjects').options.length; i++)
			{ Add2List('cmbProject',document.getElementById('cmbProjects').options[i].value,document.getElementById('cmbProjects').options[i].text,1,1,0); }

		loadExtensions('req',document.getElementById('cmbProjects').value,0);

		document.getElementById('cmbType').focus();		// focus the first form object
		break;

	case "req":
		ajax(reqProject,4,'post',gbl_uriProject+"code/tracker.php",'action=new&target=issue&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formDetails','','','','',"createIssue('succ');","createIssue('fail');","createIssue('busy');","createIssue('timeout');","createIssue('inactive');");
		break;

	case "busy":
		if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
		createIssue('req');
		break;
	case "timeout":
		if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
		createIssue('req');
		break;
	case "succ":
		togglePopup('hide');

		// add the newly created issue to the list
		if (DATA['project'] == document.getElementById('cmbProjects').value)		// if the user just added an issue to the project that is currently being viewed, then add it to the list
			{ document.getElementById('tblContent').innerHTML += "<tr onClick=\"window.open('default.php?p=tracker.issue.html&i="+DATA['id']+"','_blank');\"><td class='tdCol1'><label>"+pad(DATA['id'], 5)+"</label></td><td class='tdCol2 "+DATA['severity'].toLowerCase()+"'>"+DATA['severity'].toLowerCase()+"</td><td class='tdCol3'>"+DATA['created'].substr(0,10)+"</td><td class='tdCol4'>"+DATA['updated'].substr(0,10)+"</td><td class='tdCol5'>&nbsp;</td><td class='tdCol6'>"+PIPED+"</td><td class='tdCol7'><img src='home/"+gbl_nameUser+"/imgs/tracker.follow.png' class='' onClick=\"if(event.stopPropagation){event.stopPropagation();} event.cancelBubble=true; followIssue('req',"+DATA['id']+",this);\" title='Follow this issue' /></td></tr>"; }
		break;
	case "fail":
		if (CAPTCHAS) { reCaptcha(''); }
		break;
	case "inactive":
		// no reason to display anything because this section isn't applicable to this function
		break;
   }
}


function followIssue(strAction,intIssue,objImage) {
// tags the desired issue to be followed by the users account (whenver updates are made)
// strAction	the action to take below
// intIssue	the issue id to (un)follow
// objImage	the image associated with the issue depicting whether it is being followed or not
   switch(strAction) {
	case "req":
		var action = 'follow';
		if (objImage.className.indexOf('following') > -1) { action = 'unfollow'; }

		ajax(reqProject,4,'post',gbl_uriProject+"code/tracker.php",'action='+action+'&target=issue&issue='+escape(intIssue)+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',function(){followIssue('succ',intIssue,objImage);},function(){followIssue('fail',intIssue,objImage);},function(){followIssue('busy',intIssue,objImage);},function(){followIssue('timeout',intIssue,objImage);},function(){followIssue('inactive',intIssue,objImage);});
		break;
	case "busy":
		if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
		followIssue('req',intIssue,objImage);
		break;
	case "timeout":
		if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
		followIssue('req',intIssue,objImage);
		break;
	case "succ":
		if (objImage.className.indexOf('following') > -1) { objImage.className = ''; } else { objImage.className = 'following'; }

		break;
	case "fail":
		// no reason to display anything because the server-side script will handle the message
		break;
	case "inactive":
		// no reason to display anything because this section isn't applicable to this function
		break;
   }
}










// GLOBALS




// INITIALIZATION FUNCTIONS




// FUNCTIONALITY OF DASHBOARD HEADER

function adjPage(strAction,strName) {
// adjusts which "page" needs to be displayed: Desktop, Social
	if (strName == 'Social') {
		document.getElementById('divContainer_Desktop').style.display = 'none';
		document.getElementById('ulOpened').style.visibility = 'hidden';

		document.getElementById('divContainer_Social').style.display = 'block';

		document.getElementById('liSocialToggle').innerHTML = "<img id='imgDashboard_Social' src='home/"+gbl_nameUser+"/imgs/tracker.desktop.png' onClick=\"adjPage('req','Desktop');\" title=\"Switch to the dashboard of webBooks\" />";
	} else if (strName == 'Desktop') {
		document.getElementById('divContainer_Social').style.display = 'none';

		document.getElementById('divContainer_Desktop').style.display = 'block';
		document.getElementById('ulOpened').style.visibility = 'visible';

		document.getElementById('liSocialToggle').innerHTML = "<img id='imgSocial_Dashboard' src='home/"+gbl_nameUser+"/imgs/tracker.social_disabled.png' onClick=\"if(this.disabled==false){adjPage('req','Social');}\" title=\"Switch to the social interface of webBooks\" />";
	}

	if (strName == 'Desktop') { return true; }

//	document.getElementById('div'+CamelCase).innerHTML = "<img src='home/${UN}/imgs/tracker.loading.gif' style='position: absolute; left: 50%; top: 50%; margin-left: -64px; margin-top: -64px; width: 128px; height: 128px;' />";
	switch(strAction) {
		case "req":
			ajax(reqIO,4,'get',gbl_uriProject+"code/tracker.php",'action=check&target=provider&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value)+'&uri='+escape(socialURI),'','','','','',"adjPage('succ','"+strName+"');","adjPage('fail','"+strName+"');","adjPage('busy','"+strName+"');","adjPage('timeout','"+strName+"');","adjPage('inactive','"+strName+"');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			adjPage('req',strName);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			adjPage('req',strName);
			break;
		case "succ":
			document.getElementById('ifProvider_Social').src = socialURI;
			break;
		case "fail":
			// no reason to display anything because this section isn't applicable to this function
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




// FUNCTIONALITY OF FOOTER ICONS

function showAddons(strAction) {
// shows the popup with all the available addons so far.  NOTE: this is temporary and will be
// replaced with a refernce to the CS.org page ultimately.
   switch(strAction) {
	case "show":
		alert("There are no addons for this project.");
		return true;

		var HTML = "<div id='divPopupClose' onClick=togglePopup('hide');>&times;</div>" +
			"<h3>&nbsp;Addons&nbsp;</h3>" +
			"<div class='divBody divBodyFull'>" +
			"	<form id='formAddons' action=''>" +
			"	<ul id='ulAddonList'>" +
			"		<li><input type='checkbox' id='Accounting' class='checkbox' /><label for='Accounting'>Accounting</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.accounting.png' />Most organizations will require this module in order to keep their accounting details. Currently this addon provides access to 'Accounts Receivable', 'Accounts Payable', 'General Journal', and the 'General Ledger'." +
			"		<li>&nbsp;" +
			"		<li><input type='checkbox' id='Asset_Management' class='checkbox' /><label for='Asset_Management'>Asset Management</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.asset_management.png' />Does your company have assets that need to be managed? With this module you will have the ability to do just that! There is also the ability to convert assets into inventory and vice versa for flexibility." +
			"		<li>&nbsp;" +
			"		<li><input type='checkbox' id='Customer_Accounts' class='checkbox' /><label for='Customer_Accounts'>Customer Accounts</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.customer_accounts.png' />Not all organizations will require the ability to manage customer accounts. However, if you do, then this module is for you. This module also gives you the ability to specify how each customer has been acquired." +
			"		<li>&nbsp;" +
			"		<li><input type='checkbox' id='Inventory' class='checkbox' /><label for='Inventory'>Inventory</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.inventory.png' />Do you sell products or services? Using this module will help you keep track of inventory quantities, back orders, item specs, discounts, commissions, and much more!" +
			"		<li>&nbsp;" +
			"		<li><input type='checkbox' id='Quotes_And_Invoices' class='checkbox' /><label for='Quotes_And_Invoices'>Quotes &amp; Invoices</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.quotes_and_invoices.png' />Just as the name suggests, this module is for creating quotes and invoices. If you company also handles leases, then you can use this module for that keeping track of that as well!" +
			"		<li>&nbsp;" +
			"		<li><input type='checkbox' id='Work_Orders' class='checkbox' /><label for='Work_Orders'>Work Orders</label>" +
			"		<li><img src='home/"+gbl_nameUser+"/imgs/tracker.addon.work_orders.png' />Used as a way to issue work to desired employees, the work orders module can keep a history of all the work performed on a per job basis. The information in here can be converted into an Invoice and vice versa." +
			"		<li>&nbsp;" +
			"		<li class='right'><input type='checkbox' id='retainDB' class='checkbox fleft' checked /><label for='retainDB' class='fleft'>Keep DB info when uninstalling</label><input type='button' value='(Un)install' class='button OHButton' onClick=\"showAddons('req');\" />" +
			"	</ul>" +
			"	</form>" +
			"</div>";
		document.getElementById('divPopup').innerHTML = HTML;

		// check the server to see which modules are currently installed
		ajax(reqIO,4,'post',gbl_uriProject+"code/tracker.php",'action=check&target=addons&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"showAddons('populate');","showAddons('fail');","showAddons('busy');","showAddons('timeout');","showAddons('inactive');");

		// now show the popup
		togglePopup('show');
		break;
	case "populate":				// this is called to populate the checkboxes that were created in the popup from above
		var modules = PIPED.split("|");
		for (var I=0; I<modules.length; I++) {
			if (document.getElementById(modules[I]))	// populate the shown modules while excluding others (e.g. System Configuration, Business Configuration, Employees)
				{ document.getElementById(modules[I]).checked = true; }
		}
		break;
	case "req":
		ajax(reqIO,4,'post',gbl_uriProject+"code/tracker.php",'action=modify&target=addons&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formAddons','','','','',"showAddons('succ');","showAddons('fail');","showAddons('busy');","showAddons('timeout');","showAddons('inactive');");
		break;
	case "busy":
		if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
		showAddons('req',strScript,strTarget,strObject,strValue,pipeDisplay);
		break;
	case "timeout":
		if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
		showAddons('req',strScript,strTarget,strObject,strValue,pipeDisplay);
		break;
	case "succ":
		location.reload();			// refresh the screen so the new module additions take place
		break;
	case "fail":
		// the server-side script will handle any messages to the user
		break;
	case "inactive":
		// no reason to display anything because this section isn't applicable to this function
		break;
   }
}


function showBug(strAction) {
// shows the popup so the user can submit a bug to CS staff.  NOTE: this is temporary and will be
// replaced with a refernce to the CS.org page ultimately.
	switch(strAction) {
		case "show":
			var HTML = "<div id='divPopupClose' onClick=togglePopup('hide');>&times;</div>" +
				"<h3>&nbsp;Report A Bug&nbsp;</h3>" +
				"<div class='divBody divBodyFull'>" +
				"	<form id='formIssue' action=''>" +
				"	<ul id='ulBug'>" +
				"		<li><label>Title</label><input type='textbox' id='title' class='textbox OFTextbox' maxlength='128' onBlur=\"validate(this,null,'![=<>;]','Title',1);\" />" +
				"		<li><label>Description</label><textarea id='description' rows='11' class='textbox OFTextbox' maxlength='3072' onBlur=\"validate(this,null,'![=<>;]','Description',1);\"></textarea>";
			if (CAPTCHAS) {
				HTML +=	"		<li><label>Captcha</label><input type='textbox' id='txtCaptcha' placeholder='Captcha' class='textbox' autocomplete='off' onBlur=\"validate(this,null,'[^a-zA-Z \\\\-]','Captcha',1);\" /><img src='home/"+gbl_nameUser+"/imgs/refresh.png' id='imgCaptcha' onclick=\"reCaptcha('');\" title=\"Refresh the captcha image\" /><input type='button' id='btnSubmit' value='Submit' class='button' onClick=\"showBug('req');\" />" +
					"		<li><img src='' id='captcha' />";
			} else {
				HTML +=	"		<li><input type='button' id='btnSubmit' value='Submit' class='button' onClick=\"showBug('req');\" />";
			}
			HTML +=	"	</ul>" +
				"	</form>" +
				"</div>";
			document.getElementById('divPopup').innerHTML = HTML;

			// now show the popup
			togglePopup('show');
			if (CAPTCHAS) { reCaptcha(''); }
			document.getElementById('title').focus();
			break;
		case "req":
			ajax(reqIO,4,'post',gbl_uriProject+"code/_share.php",'action=send&target=bug&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formIssue','','','','',"showBug('succ');","showBug('fail');","showBug('busy');","showBug('timeout');","showBug('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			showBug('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			showBug('req');
			break;
		case "succ":
			togglePopup('hide');
			break;
		case "fail":
			if (CAPTCHAS) { reCaptcha(''); }
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function showFeature(strAction) {
	// shows the popup so the user can submit a feature request to CS staff.  NOTE: this is temporary and will be
	// replaced with a refernce to the CS.org page ultimately.
	switch(strAction) {
		case "show":
			var HTML = "<div id='divPopupClose' onClick=togglePopup('hide');>&times;</div>" +
				"<h3>&nbsp;Request A Feature&nbsp;</h3>" +
				"<div class='divBody divBodyFull'>" +
				"	<form id='formFeature' action=''>" +
				"	<ul id='ulBug'>" +
				"		<li><label>Title</label><input type='textbox' id='title' class='textbox OFTextbox' maxlength='128' />" +
				"		<li><label>Description</label><textarea id='description' rows='11' class='textbox OFTextbox'></textarea>";
			if (CAPTCHAS) {
				HTML +=	"		<li><label>Captcha</label><input type='textbox' id='txtCaptcha' placeholder='Captcha' class='textbox' autocomplete='off' onBlur=\"validate(this,null,'[^a-zA-Z \\\\-]','Captcha',1);\" /><img src='home/"+gbl_nameUser+"/imgs/refresh.png' id='imgCaptcha' onclick=\"reCaptcha('');\" title=\"Refresh the captcha image\" /><input type='button' id='btnSubmit' value='Submit' class='button' onClick=\"showFeature('req');\" />" +
					"		<li><img src='' id='captcha' />";
			} else {
				HTML +=	"		<li><input type='button' id='btnSubmit' value='Submit' class='button' onClick=\"showBug('req');\" />";
			}
			HTML +=	"	</ul>" +
				"	</form>" +
				"</div>";
			document.getElementById('divPopup').innerHTML = HTML;
			
			// now show the popup
			togglePopup('show');
			if (CAPTCHAS) { reCaptcha(''); }
			document.getElementById('title').focus();
			break;
		case "req":
			ajax(reqIO,4,'post',gbl_uriProject+"code/_share.php",'action=send&target=feature&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formFeature','','','','',"showFeature('succ');","showFeature('fail');","showFeature('busy');","showFeature('timeout');","showFeature('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			showFeature('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			showFeature('req');
			break;
		case "succ":
			togglePopup('hide');
			break;
		case "fail":
			if (CAPTCHAS) { reCaptcha(''); }
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function showCSIO(strName,strURI) {
// shows the screens (that interact with cliquesoft.org) related to the footer icons surrounding the copyright notice
	var LIs = document.getElementById('ulOpened').getElementsByTagName('li');	// stores all the <li> nodes in the <ul>
	strName = strName.replace(/&/g,'And');			// replace any '&' characters with 'And' to prevent processing errors below
	var CamelCase = strName.replace(/ /g,'');			// condense things like 'System Configuration' to 'SystemConfiguration' (aka CamelCase)

	// hide any currently viewed module screen and module icon in the footer
	for (var i=0; i<Screens.length; i++) {
		document.getElementById('div'+Screens[i]).style.display='none';
		LIs[i].className=LIs[i].className.replace(/ liSel/g,'');
	}
	document.getElementById('divAddons').style.display='none';
	document.getElementById('divBug').style.display='none';
	document.getElementById('divFeature').style.display='none';

	// disable the 'close' icon - the user can just select any icon in the 'ulOpened' to switch screens
	document.getElementById('imgClose_Dashboard').src='home/'+gbl_nameUser+'/imgs/tracker.close.png';

	// show the <div> we are requesting
	document.getElementById('div'+CamelCase).style.display='block';

	// load the associated URI in the iframe for the <div> we just showed
	document.getElementById('if'+CamelCase).src = strURI;
}




// FUNCTIONALITY OF SEARCHING THE DB FOR MATCHING RESULTS




// FUNCTIONALITY OF COMMON CALLS

function showCalendar(strTextbox,evtCoord,intPos) {
// shows the calendar on screen at the specified coordinates.
// NOTE: this function is responsible for all user i/o (e.g. handling null textboxes, invalid dates, etc)
// strTextbox	the textbox that will contain the selected date
// evtCoord	the passed event (so we have access to various methods)
// intPos	display to the left (3) or right (1).
// [callback]	a callback function for a successful date assignment
	objCalTarget = strTextbox;				// this assigns the passed object value to the variable used in the _calendar.js file
	document.getElementById(strTextbox).value = '';		// remove any prior value

	if (evtCoord.clientX) {
		var intLeft = evtCoord.clientX;
		var intTop = evtCoord.clientY;
	} else {
		var intLeft = evtCoord.pageX;
		var intTop = evtCoord.pageY;
	}

	if (intPos == 3) { intLeft -= 300; }			// if the calendar needs to be aligned on the left-hand side of the screen
	document.getElementById('divCalendar').style.top = intTop + 'px';
	document.getElementById('divCalendar').style.left = intLeft + 'px';
	document.getElementById('divCalendar').style.display='block';
	document.getElementById('cmbCalMonth').focus();

	if (arguments.length > 3) { codeCallback = arguments[3]; }	// if we have a passed callback function, then set the global variable to that passed value for proper execution!
}


function updateClock() {
// http://www.elated.com/articles/creating-a-javascript-clock/
	var currentTime = new Date ( );

	var currentHours = currentTime.getHours ( );
	var currentMinutes = currentTime.getMinutes ( );

	// Pad the minutes and seconds with leading zeros, if required
	currentMinutes = ( currentMinutes < 10 ? "0" : "" ) + currentMinutes;

	// Choose either "AM" or "PM" as appropriate
	var timeOfDay = ( currentHours < 12 ) ? "AM" : "PM";

	// Convert the hours component to 12-hour format if needed
	currentHours = ( currentHours > 12 ) ? currentHours - 12 : currentHours;

	// Convert an hours component of "0" to "12"
	currentHours = ( currentHours == 0 ) ? 12 : currentHours;

	// Update the time display
	document.getElementById("lblTime_Dashboard").innerHTML = currentHours + ":" + currentMinutes + " " + timeOfDay;
	document.getElementById("lblTime_Social").innerHTML = currentHours + ":" + currentMinutes + " " + timeOfDay;
}


function switchTabs(strScreen,intScreen) {
// switches the screen to match the tab clicked at the top of each page
// strScreen		the general portion of the screen id value to adjust (e.g. divTabs_SystemConfiguration)
// intScreen		the specific index of the strScreen that needs to be shown (e.g. 0 > divTabs_SystemConfiguration0)
// [strURI]		an optional value to pass for setting the 'Help' tab iframe.src value
	for (var i=0; i<100; i++) {
		if (! document.getElementById(strScreen+i)) { break; }
		document.getElementById(strScreen+i).style.display = 'none';
	}
	document.getElementById(strScreen+intScreen).style.display = 'block';

	// if we're on a mobile device, we need to take additional steps...
	if (Mobile) {
		document.getElementById('divOverlay').style.display = 'none';
		document.getElementById('ulTabs'+strScreen.substr(strScreen.indexOf('_'))).style.display = 'none';
		document.getElementById('ulButtons'+strScreen.substr(strScreen.indexOf('_'))).style.display = 'none';
	}

	// if the user clicked on a 'Help' tab, then...
	if (arguments.length>2) {
		var iframe = document.getElementById(strScreen+intScreen).getElementsByTagName('iframe')[0];

		document.body.style.cursor = "wait";		// indicate that work is being done
		if (iframe.src == 'about:blank') { iframe.src = arguments[2]; }		// if the iframe doesn't have any page loaded, then load the one passed!
	}
}


function switchBtns(strScreen) {
// switches the buttons for each tab on a screen based on the button information passed
	var li, ul=document.getElementById(strScreen);

	document.getElementById(strScreen).innerHTML = '';		// erase the currently displayed buttons
	for (var i=1; i<arguments.length; i=i+2) {
		li=document.createElement("li");			// create a new <li> each iteration
		li.innerHTML = "<input type='button' value='"+arguments[i]+"' class='button' onClick=\""+arguments[i+1]+"\" />\n";	// REMOVED due to it using: "\&quot;...\&quot;" which caused a processing error!
		//li.innerHTML = "<input type='button' value='"+arguments[i]+"' class='button' onClick="+arguments[i+1]+" />\n";	// NOTE: the trailing '\n' was added so that the spacing would be maintained while switching between module screens
		ul.appendChild(li);
	}
}


function switchScrn(strName) {
// switches the screen to match the icon clicked at the bottom of each page
// strName	the name of the module that should be opened (e.g. 'System Configuration')
	strName = strName.replace(/&/g,'And');				// replace any '&' characters with 'And' to prevent processing errors below
	var CamelCase = strName.replace(/ /g,'');			// condense things like 'System Configuration' to 'SystemConfiguration' (aka CamelCase)
	var LIs = document.getElementById('ulOpened').getElementsByTagName('li');	// stores all the <li> nodes in the <ul>

	for (var i=0; i<Screens.length; i++) {				// hide any currently viewed module screen and module icon in the footer
		document.getElementById('div'+Screens[i]).style.display='none';
		LIs[i].className=LIs[i].className.replace(/ liSel/g,'');
	}
	document.getElementById('divAddons').style.display = 'none';	// also hide the other default screens (in case one of them was currently being viewed)

	// NOTE: the below three lines are commented out for this project since we don't want the ability to close any 'extensions' (e.g. Admin)
	//if (strName == 'Dashboard')					// dis/enable the close image depending on the module screen selected
		{ document.getElementById('imgClose_Dashboard').src='home/'+gbl_nameUser+'/imgs/tracker.close_disabled.png'; }
	//else
	//	{ document.getElementById('imgClose_Dashboard').src='home/'+gbl_nameUser+'/imgs/tracker.close.png'; }

	if (document.getElementById('div'+CamelCase)) {			// if the module is already opened, then just switch to it (otherwise, we need to open that module)
		document.getElementById('div'+CamelCase).style.display='block';		// show the <div> we just created
		for (i=0; i<Screens.length; i++)			// find and assign the correct class to the appropriate module icon in the footer
			{ if (CamelCase == Screens[i]) {LIs[i].className=LIs[i].className += ' liSel'; break;} }

		// if we're on a mobile device, we need to take additional steps...
		if (Mobile) {
			document.getElementById('divOverlay').style.display = 'none';
			document.getElementById('divFooter').style.display = 'none';
		}

		return true;						// exit if we just needed to show an existing screen!
	}

	// if we've made it here, then we need to open the requested module (e.g. add icon in footer, open a screen for its content, etc)
	Screens.push(CamelCase);					// add the screen to the global variable storing all the opened screens

	var d = document.createElement('div');				// create a new <div> to receive the contents of the module
	d.id = 'div'+CamelCase;						// give the new <div> an id
	document.getElementById('divContainer_Desktop').appendChild(d);	// add the <div> to the form
	document.getElementById('div'+CamelCase).innerHTML = "<img src='home/"+gbl_nameUser+"/imgs/tracker.loading.gif' style='position: absolute; left: 50%; top: 50%; margin-left: -64px; margin-top: -64px; width: 128px; height: 128px;' />";
	document.getElementById('div'+CamelCase).style.display='block';	// show the <div> we just created

	$("#ulOpened").append("<li class='liTab liSel' onClick=\"switchScrn('"+strName+"'); adjTabs('ulOpened','liTab','liSel',this);\"><img title='"+strName+"' src='home/"+gbl_nameUser+"/imgs/tracker.module."+strName.toLowerCase().replace(/ /g,'_')+".png' class='Screens' />");

	checkFile(strName.toLowerCase().replace(/ /g,'_'),CamelCase);
}


function closeScrn() {
// closes the module screen that is currently in focus
	var UL = document.getElementById('ulOpened');
	var LIs = UL.getElementsByTagName('li');			// stores all the <li> nodes in the <ul>

	for (var i=0; i<LIs.length; i++) {				// go through each opened screen to close the one that's currently viewed...
		if (LIs[i].className.match(/ liSel/)) {
			if (i == 0) { return true; }			// exit this function if the user is trying to delete the Dashboard

			var e = document.getElementById('div'+Screens[i]);		// delete the module screen <div>
			e.parentNode.removeChild(e);

			UL.removeChild(LIs[i]);				// delete the module screen icon in the footer

			Screens.splice(i, 1);				// delete the array value of the module screen to close
			break;
		}
	}
	document.getElementById('divAddons').style.display='none';	// hide any opened CSIO screens
	document.getElementById('divBug').style.display='none';
	document.getElementById('divFeature').style.display='none';

	document.getElementById('liDashboard').click();
}


function checkFile(filename,CamelCase) {
// this checks if the associated external .js and .css files have been loaded for the module
	// test if the external files have already been loaded, and exit if they have!
	var Scripts = document.getElementsByTagName("head")[0].getElementsByTagName('script');		// stores all the external referenced <script> files
	for (var i=0; i<Scripts.length; i++) {
		if (Scripts[i].src.indexOf(filename) > -1) {		// if the external file has already been added to the DOM, init the form then exit!
			$("#div"+CamelCase).hide().load("code/tracker."+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value), {asdf:'asdf'}, function(){eval("init_"+CamelCase+"('req')")}).fadeIn('slow');
//			$("#div"+CamelCase).hide().ajax({
//				type: 'POST',
//				url: "code/"+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value),
//				success: function(){eval("init_"+CamelCase+"('req')")}
//			}).fadeIn('slow');
	// REMOVED 2019/08/20 - the functions to load should be called at the bottom of the loaded .js file
	//		eval("init_"+CamelCase+"('req');");		//   BUT not before we set the form values
			return true;
		}
	}

// VER2 - switch this over to use _POST instead of _GET
	// if we've made it down here, then we need to get the files...
	loadFile('link',"home/"+gbl_nameUser+"/look/tracker."+filename+".css?cache=0", $("#div"+CamelCase).hide().load("code/tracker."+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value)).fadeIn('slow'), {asdf:'asdf'});
// _POST attempts:
//	loadFile('link',"home/"+gbl_nameUser+"/look/tracker."+filename+".css?cache=0", function(){
//		$("#div"+CamelCase).hide().ajax("code/"+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value),{type: 'POST'});
//			-OR-
//		$("#div"+CamelCase).hide().ajax({
//			type: 'POST',
//			url: "code/"+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value)
//		}).fadeIn('slow')
//	});
//alert("loading: code/tracker."+filename+".js?cache=0");
	loadFile('script',"code/tracker."+filename+".js?cache=0", "");

//$('#div"+CamelCase+"').hide().ajax({type:'POST',url:'code/"+filename+".php?action=init&target=screen&username="+escape(document.getElementById('hidUsername').value)+"&SID="+escape(document.getElementById('hidSID').value)+"}).fadeIn('slow')
//$('#div'+CamelCase).hide().ajax({type:'POST',url:'code/'+filename+'.php?action=init&target=screen&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value)}).fadeIn('slow');
}


function loadFile(sType,sURI,sCallback) {
// this function dynamically loads an external .js or .css file on-demand (to keep browser resources low)
// http://stackoverflow.com/questions/8586446/dynamically-load-external-javascript-file-and-wait-for-it-to-load-without-usi
// sType	the type of file to load: link, script
// sURI	the URI of the file to load
// sCallback	the code to execute after successfully loading the file
	var ref = document.createElement(sType);

	if (sType == 'script') {
		ref.setAttribute("type","text/javascript");
		ref.setAttribute("src",sURI);
	} else	if (sType == 'link') {
		ref.setAttribute("rel","stylesheet");
		ref.setAttribute("type","text/css");
		ref.setAttribute("href",sURI);
	}

	document.getElementsByTagName('head')[0].appendChild(ref);
	if (sCallback == '') { return true; }

	ref.async = true;
	ref.onreadystatechange = ref.onload = function() {
		var state = ref.readyState;
		if (! sCallback.done && (! state || /loaded|complete/.test(state))) {
			sCallback.done = true;

			if (typeof(sCallback) === 'function')	// http://stackoverflow.com/questions/1042138/javascript-check-if-function-exists/1042154#1042154
				{ sCallback(); }		// using this line, the value can be passed as: whatever('...') -OR- function(){alert('hello world')}
								// NOTE: since the function is passed directly here, there is no reason to check
			else
				{ eval(sCallback); }		// using this line, the value can be passed as: "alert('hello world');"
		}
	};
}


function loadExtensions(strAction,intProject,intExtension) {
// loads the extensions for the selected project
// NOTE: this has to be in this file since it is requested in both tracker.html and tracker.issue.html!!!
	switch(strAction) {
		case "req":
			ajax(reqExtensions,4,'post',gbl_uriProject+"code/tracker.php",'action=load&target=extensions&project='+intProject+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"loadExtensions('succ','"+intProject+"','"+intExtension+"');","loadExtensions('fail','"+intProject+"','"+intExtension+"');","loadExtensions('busy','"+intProject+"','"+intExtension+"');","loadExtensions('timeout','"+intProject+"','"+intExtension+"');","loadExtensions('inactive','"+intProject+"','"+intExtension+"');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			loadExtensions('req',intProject,intExtension);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			loadExtensions('req',intProject,intExtension);
			break;
		case "succ":
			var e = XML.getElementsByTagName("extensions").item(0).getElementsByTagName("extension");

			document.getElementById('cmbExtension').options.length = 0;	// erase any existing values

			for (var i=0; i<e.length; i++)
				{ Add2List('cmbExtension', e[i].getAttribute('uid'), e[i].firstChild.data, 1, 1, 0); }

			if (intExtension != 0)		// if an extension was specified, then select it from the list
				{ selListbox('cmbExtension',intExtension); }
			else				// otherwise we need to blank out the value
				{ document.getElementById('cmbExtension').selectedIndex = -1; }

			if (document.getElementById('divHistory'))
				{ loadHistory('req', URI['i']); }		// we can call this now that all the extensions have been loaded (so the <select> value substitution works in the 'Old Value/New Value' columns)
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}

