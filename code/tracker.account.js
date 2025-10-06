// _account.js	a standard module that provides the relevant page IO for
//		account functionality of this project.
//
// Created	2019-07-12 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019-11-05 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqAccount;					// used to request the "Account" content via AJAX


function showAccount(strAction) {
	switch(strAction) {
		case "req":
			togglePopup('show');
			document.getElementById('divPopup').innerHTML="<div id='divPopupClose' onClick=togglePopup('hide');>&times;</div> <label id='lblPopupLoading'>Loading...</label> <img id='imgPopupLoading' src='home/"+gbl_nameUser+"/imgs/tracker.loading.gif' />";
			ajax(reqAccount,4,'post',gbl_uriProject+"code/tracker.account.php",'action=load&target=account&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"showAccount('succ');","showAccount('fail');","showAccount('busy');","showAccount('timeout');","showAccount('inactive');");
			break;

		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			showAccount('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			showAccount('req');
			break;
		case "succ":
			// Store permanent values in hidden objects and/or cookies

			// Make GUI adjustments
			HTML =	"<div id='divPopupClose' onClick=togglePopup('hide');>&times;</div>" +
				"<h3>&nbsp;Account&nbsp;</h3>" +
				"<div class='divBody divBodyFull'>" +
				"	<p>" +
				"		This popup allows you to create an account or save updated account information based on your " +
				"		logged in status." +
				"	</p>" +
				"	<form action='' id='formAccount'>" +
				"	<ul>" +
				"		<li><label>First name</label><input type='textbox' id='txtFirstName' value='' maxlength='24' class='textbox' onBlur=\"validate(this,null,'[^a-zA-Z\\\\-]','First Name',1);\" />" +
				"		<li><label>Last name</label><input type='textbox' id='txtLastName' value='' maxlength='24' class='textbox encrypted' onBlur=\"validate(this,null,'[^a-zA-Z0-9 \\\\.\\\\-]','Last Name',1);\" />" +
				"		<li><label>Alias</label><input type='textbox' id='txtAlias' maxlength='32' class='textbox' value='' title='The name that is displayed publically to avoid showing your username or real name' onBlur=\"validate(this,null,'![=<>;]','Alias',1);\" />" +
				"		<li><label>Username</label><input type='textbox' id='txtUsername' value='' maxlength='32' class='textbox' onKeyUp=\"this.value=this.value.toLowerCase();\" onBlur=\"validate(this,null,'[^a-zA-Z0-9_\\\\-]','Username',1);\" />" +
				"		<li><label>Email</label><input type='textbox' id='txtEmail' value='' maxlength='128' class='textbox' onBlur=\"validate(this,null,'[^a-zA-Z0-9@\\\\._\\\\-]','Email',1);\" />" +
				"		<li><label>Password</label><input type='password' id='txtPassword' value='' maxlength='32' placeholder='Password' class='password encrypted' title=\"The new password you would like to assign to this account\" onBlur=\"validate(this,null,'![=<>;]','Password',1);\" /><input type='password' id='txtConfirm' value='' maxlength='32' placeholder='Confirm' class='password encrypted' title=\"Re-enter to confirm the new password to use for the account\" onBlur=\"validate(this,null,'![=<>;]','Confirm Password',1);\" />";

			if (! MAPPED) {
				HTML +=	"		<li><label>Security Question 1</label><select id='lstQuestion01' size='1' class='listbox encrypted' onChange=\"document.getElementById('txtQuestion01').value=this.options[this.selectedIndex].value; if(this.value==''){$(this).parent().next().show('slow')}else{$(this).parent().next().hide('slow')}\">" +
					"			<option value=\"What is your high school mascot?\">What is your high school mascot?</option>" +
					"			<option value=\"What is your father's middle name?\">What is your father's middle name?</option>"+
					"			<option value=\"What is your best friend's name?\">What is your best friend's name?</option>" +
					"			<option value=\"What is the first car you owned?\">What is the first car you owned?</option>" +
					"			<option value=\"What is the last name of your favorite teacher?\">What is the last name of your favorite teacher?</option>" +
					"			<option value=\"\">Custom Question</option>" +
					"		    </select>" +
					"		<li class='question'><label>&nbsp;</label><input type='textbox' id='txtQuestion01' maxlength='64' class='textbox encrypted' placeholder='Question' value=\"What is your high school mascot?\" onBlur=\"validate(this,null,'![=<>;]','Question 1',1);\" />" +
					"		<li>"+(Mobile ? '' : '<label>&nbsp;</label>')+"<input type='textbox' id='txtAnswer01' maxlength='32' class='textbox encrypted' placeholder='Answer' value='' onBlur=\"validate(this,null,'![=<>;]','Answer 1',1);\" />" +
					"		<li><label>Security Question 2</label><select id='lstQuestion02' size='1' class='listbox encrypted' onChange=\"document.getElementById('txtQuestion02').value=this.options[this.selectedIndex].value; if(this.value==''){$(this).parent().next().show('slow')}else{$(this).parent().next().hide('slow')}\">" +
					"			<option value=\"What is your mother's maiden name?\">What is your mother's maiden name?</option>" +
					"			<option value=\"Who is your favorite all-time entertainer?\">Who is your favorite all-time entertainer?</option>" +
					"			<option value=\"What is your favorite pet's name?\">What is your favorite pet's name?</option>" +
					"			<option value=\"What is the name of the hospital where you were born?\">What is the name of the hospital where you were born?</option>" +
					"			<option value=\"Where did you graduate from high school?\">Where did you graduate from high school?</option>" +
					"			<option value=\"\">Custom Question</option>" +
					"		    </select>" +
					"		<li class='question'><label>&nbsp;</label><input type='textbox' id='txtQuestion02' maxlength='64' class='textbox encrypted' placeholder='Question' value=\"What is your mother's maiden name?\" onBlur=\"validate(this,null,'![=<>;]','Question 2',1);\" />" +
					"		<li>"+(Mobile ? '' : '<label>&nbsp;</label>')+"<input type='textbox' id='txtAnswer02' maxlength='32' class='textbox encrypted' placeholder='Answer' value='' onBlur=\"validate(this,null,'![=<>;]','Answer 2',1);\" />" +
					"		<li><label>Security Question 3</label><select id='lstQuestion03' size='1' class='listbox encrypted' onChange=\"document.getElementById('txtQuestion03').value=this.options[this.selectedIndex].value; if(this.value==''){$(this).parent().next().show('slow')}else{$(this).parent().next().hide('slow')}\">" +
					"			<option value=\"What is the name of the street where you grew up?\">What is the name of the street where you grew up?</option>" +
					"			<option value=\"What is your favorite place to visit?\">What is your favorite place to visit?</option>" +
					"			<option value=\"What is your favorite song?\">What is your favorite song?</option>" +
					"			<option value=\"Who is your favorite author?\">Who is your favorite author?</option>" +
					"			<option value=\"What was your first job?\">What was your first job?</option>" +
					"			<option value=\"\">Custom Question</option>" +
					"		    </select>" +
					"		<li class='question'><label>&nbsp;</label><input type='textbox' id='txtQuestion03' maxlength='64' class='textbox encrypted' placeholder='Question' value=\"What is the name of the street where you grew up?\" onBlur=\"validate(this,null,'![=<>;]','Question 3',1);\" />" +
					"		<li>"+(Mobile ? '' : '<label>&nbsp;</label>')+"<input type='textbox' id='txtAnswer03' maxlength='32' class='textbox encrypted' placeholder='Answer' value='' onBlur=\"validate(this,null,'![=<>;]','Answer 3',1);\" />";
			}

			if (! CAPTCHAS || MAPPED) { HTML += "		<li>"; } else { HTML += "		<li><label>Captcha</label><input type='textbox' id='txtCaptcha' placeholder='Captcha' class='textbox' autocomplete='off' onBlur=\"validate(this,null,'[^a-zA-Z\\\\- ]','Captcha',1);\" /><img src='home/"+gbl_nameUser+"/imgs/refresh.png' id='imgCaptcha' onclick=\"reCaptcha('');\" title=\"Refresh the captcha image\" />"; }

			if (! MAPPED) {
				if (document.getElementById('hidSID').value == '')	// if the user is NOT logged in, then present a 'Create' account button
					{ HTML += "<input type='button' id='btnAccount' value='Create' class='button' onClick=\"saveAccount('req','create');\" />"; }
				else
					{ HTML += "<input type='button' id='btnAccount' value='Save' class='button' onClick=\"saveAccount('req','save');\" />"; }

				if (CAPTCHAS) { HTML += "		<li><img src='' id='captcha' />"; }
			}

			HTML += "	</ul>" +
				"	</form>" +
				"</div>";

			document.getElementById('divPopup').innerHTML = HTML;

			// Fill any form objects
			if (CAPTCHAS && ! MAPPED) { reCaptcha(''); }
			document.getElementById('txtFirstName').focus();

			if (! XML.getElementsByTagName("profile")[0]) { return true; }		// if the user wants to create an account, then no need to process anything else!

			var p = XML.getElementsByTagName("profile")[0];
			var i = XML.getElementsByTagName("identity")[0];
			var I = XML.getElementsByTagName("images")[0];
			var c = XML.getElementsByTagName("contact")[0];
			var q = XML.getElementsByTagName("security")[0].getElementsByTagName("question");
			var Q = XML.getElementsByTagName("security")[0].getElementsByTagName("answer");

			// load the form values
			document.getElementById('txtFirstName').value = i.getAttribute('first');
			document.getElementById('txtLastName').value = i.getAttribute('last');
			document.getElementById('txtAlias').value = i.getAttribute('alias');
			document.getElementById('txtUsername').value = i.getAttribute('username');
			document.getElementById('txtEmail').value = c.getAttribute('email');

			// process the saved questions
			if (! MAPPED) {
				if (! q[0].firstChild) { document.getElementById('lstQuestion01').selectedIndex = 0; } else {
					if (! selListbox('lstQuestion01',q[0].firstChild.data.replace("\\'","'")))
						{ document.getElementById('lstQuestion01').selectedIndex = document.getElementById('lstQuestion01').options.length-1; }
				}
				if (document.getElementById('lstQuestion01').selectedIndex == document.getElementById('lstQuestion01').options.length-1) { document.getElementById('lstQuestion01').onchange(); }	// if 'Custom Question' was selected, then execute the code to show the associated textbox
				document.getElementById('txtQuestion01').value = (q[0].firstChild ? q[0].firstChild.data : document.getElementById('lstQuestion01').options[document.getElementById('lstQuestion01').selectedIndex].value);
				document.getElementById('txtAnswer01').value = (Q[0].firstChild ? Q[0].firstChild.data : '');

				if (! q[1].firstChild) { document.getElementById('lstQuestion02').selectedIndex = 0; } else {
					if (! selListbox('lstQuestion02',q[1].firstChild.data.replace("\\'","'")))
						{ document.getElementById('lstQuestion02').selectedIndex = document.getElementById('lstQuestion02').options.length-1; }
				}
				if (document.getElementById('lstQuestion02').selectedIndex == document.getElementById('lstQuestion02').options.length-1) { document.getElementById('lstQuestion02').onchange(); }
				document.getElementById('txtQuestion02').value = (q[1].firstChild ? q[1].firstChild.data : document.getElementById('lstQuestion02').options[document.getElementById('lstQuestion02').selectedIndex].value);
				document.getElementById('txtAnswer02').value = (Q[1].firstChild ? Q[1].firstChild.data : '');

				if (! q[2].firstChild) { document.getElementById('lstQuestion03').selectedIndex = 0; } else {
					if (! selListbox('lstQuestion03',q[2].firstChild.data.replace("\\'","'")))
						{ document.getElementById('lstQuestion03').selectedIndex = document.getElementById('lstQuestion03').options.length-1; }
				}
				if (document.getElementById('lstQuestion03').selectedIndex == document.getElementById('lstQuestion03').options.length-1) { document.getElementById('lstQuestion03').onchange(); }
				document.getElementById('txtQuestion03').value = (q[2].firstChild ? q[2].firstChild.data : document.getElementById('lstQuestion03').options[document.getElementById('lstQuestion03').selectedIndex].value);
				document.getElementById('txtAnswer03').value = (Q[2].firstChild ? Q[2].firstChild.data : '');
			}
			break;
		case "fail":
			// the server-side script will handle any messages to the user
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveAccount(strAction,strType) {
// saves the information on the popup to the DB
	switch(strAction) {
		case "req":
			// if the Tracker is being used as a module to a wrapper project, then the account values will need to be adjusted there - this project can only adjust native database information
			if (MAPPED) { alert("Your user account information can not be edited here. Please use the account section of the parent project."); return true; }

			if (document.getElementById('txtFirstName').value == '') { alert("You must provide your first name before saving your account information."); return false; }
			if (document.getElementById('txtAlias').value == '') { alert("You must provide an alias before saving your account information."); return false; }
			if (document.getElementById('txtUsername').value == '') { alert("You must provide a username before saving your account information."); return false; }
			if (document.getElementById('txtEmail').value == '') { alert("You must provide an email address before saving your account information."); return false; }
			if (document.getElementById('txtPassword').value != document.getElementById('txtConfirm').value)
				{ alert("The passwords entered do not match, please re-enter before continuing."); return false; }
			if (strType == 'create' && document.getElementById('txtPassword').value == '') { alert("You must provide a password before creating your account."); return false; }
			if (! /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/.test(document.getElementById('txtEmail').value)) {		// https://stackoverflow.com/questions/4964691/super-simple-email-validation-with-javascript
				alert("The email address entered does not appear to be properly formatted. Please check your spelling and try again.");
				return false;
			}

			ajax(reqAccount,4,'post',gbl_uriProject+"code/tracker.account.php",'action='+strType+'&target=account&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formAccount','','btnAccount','','',"saveAccount('succ','"+strType+"');","saveAccount('fail','"+strType+"');","saveAccount('busy','"+strType+"');","saveAccount('timeout','"+strType+"');","saveAccount('inactive','"+strType+"');");
			break;

		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveAccount('req',strType);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveAccount('req',strType);
			break;
		case "succ":
			togglePopup('hide');
			break;
		case "fail":
			// obtain a new captcha if the user failed for any reason (if this was enabled)
			if (CAPTCHAS) { reCaptcha(''); }

			// the server-side script will handle any messages to the user
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}

