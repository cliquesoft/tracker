// issue.js	Used to store all the javascript code associated with
//		any particular "issue" associated with a project.
//
// Created	2012/10/02 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019/11/05 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqProjects;				// used to request the "Details" content via AJAX
var reqDetails;					// used to request the "Details" content via AJAX
var reqHistory;					// used to request the "History" content via AJAX
var reqDiscussion;				// used to request the "Discussion" content via AJAX
var reqEngineering;				// used to request the "Engineering" content via AJAX
var reqResolution;				// used to request the "Resolution" content via AJAX


function loadProjects(strAction) {
	switch(strAction) {
		case "req":
			ajax(reqProjects,4,'post',gbl_uriProject+"code/tracker.php",'action=load&target=projects&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"loadProjects('succ');","loadProjects('fail');","loadProjects('busy');","loadProjects('timeout');","loadProjects('inactive');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			loadProjects('req');
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			loadProjects('req');
			break;
		case "succ":
			var p = XML.getElementsByTagName("projects").item(0).getElementsByTagName("project");

			for (var i=0; i<p.length; i++)
				{ Add2List('cmbProject', p[i].getAttribute('uid'), p[i].firstChild.data, 1, 1, 0); }

			initDetails('req', URI['i']);		// now load the details of this issue

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


//function loadExtensions(strAction,intProject,intExtension) {					see tracker._module.js for this function
//}


function initDetails(strAction,intIssue) {
	switch(strAction) {
		case "req":
			document.getElementById('cmbDevice').selectedIndex = -1;		// blank out the values
			document.getElementById('cmbPlatform').selectedIndex = -1;
			document.getElementById('cmbType').selectedIndex = -1;
			document.getElementById('cmbStatus').selectedIndex = -1;
			document.getElementById('cmbSeverity').selectedIndex = -1;

			ajax(reqDetails,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=init&target=details&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initDetails('succ',"+intIssue+");","initDetails('fail',"+intIssue+");","initDetails('busy',"+intIssue+");","initDetails('timeout',"+intIssue+");","initDetails('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initDetails('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initDetails('req',intIssue);
			break;
		case "succ":
			var d = XML.getElementsByTagName("details");
			var project, extension;
			var assigned = d[0].getAttribute("assigned").split('|');

			// Store permanent values in hidden objects and/or cookies

			// Fill any form objects
			document.getElementById('lblIssue').innerHTML=d[0].getAttribute("uid");
			document.getElementById('lblTitle').innerHTML=d[0].firstChild.data;

			project=d[0].getAttribute("project").split('|');
			selListbox('cmbProject',project[0]);
			document.getElementById('txtProjectVer').value = d[0].getAttribute("pv");
			extension=d[0].getAttribute("extension").split('|');
			document.getElementById('txtExtensionVer').value = d[0].getAttribute("ev");
			selListbox('cmbDevice',d[0].getAttribute("device"));
			selListbox('cmbPlatform',d[0].getAttribute("os"));
			document.getElementById('txtEdition').value = d[0].getAttribute("oe");
			document.getElementById('txtOSVer').value = d[0].getAttribute("ov");
			document.getElementById('txtKernelVer').value = d[0].getAttribute("kv");
			selListbox('cmbType',d[0].getAttribute("type"));
			selListbox('cmbStatus',d[0].getAttribute("status"));
			selListbox('cmbSeverity',d[0].getAttribute("severity"));
			document.getElementById('hidAssigned').value = assigned[0];
			document.getElementById('txtAssigned').value = assigned[1];

			loadExtensions('req',project[0],extension[0]);

			// Make GUI adjustments

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveDetails(strAction,intIssue) {
	switch(strAction) {
		case "req":
			document.getElementById('tblContent').innerHTML = '';			// blank out the current contents to show progress
			ajax(reqDetails,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=details&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formDetails','','','','',"saveDetails('succ',"+intIssue+");","saveDetails('fail',"+intIssue+");","saveDetails('busy',"+intIssue+");","saveDetails('timeout',"+intIssue+");","saveDetails('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveDetails('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveDetails('req',intIssue);
			break;
		case "succ":
			loadHistory('req',intIssue);
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function loadHistory(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqHistory,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=load&target=history&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"loadHistory('succ',"+intIssue+");","loadHistory('fail',"+intIssue+");","loadHistory('busy',"+intIssue+");","loadHistory('timeout',"+intIssue+");","loadHistory('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			loadHistory('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			loadHistory('req',intIssue);
			break;
		case "succ":
			var Parent = '';
			var Child = '';
			var HTML = '';
			var name = '';
			var text = '';
			var Old = '';
			var New = '';
			var by = '';
			var c = XML.getElementsByTagName("history").item(0).getElementsByTagName("change");
			var LIs = document.getElementById('divDetails').getElementsByTagName('li');

			for (var i=0; i<c.length; i++) {
				by = c[i].getAttribute("by").split('|');
				if (by[3] != '') { name=by[3]; }			// figure out which name to use in the column (in this order): alias, first+last, first 	https://stackoverflow.com/questions/17943035/how-to-get-label-text-value-form-a-html-page
				else if (by[2] != '') { name=by[1]+" "+by[2]; }
				else { name=by[1]; }

				for (var j=0; j<LIs.length; j++) {
					if (LIs[j].innerHTML.indexOf('&nbsp;') > -1) { continue; }
					text = (LIs[j].firstChild.innerText || LIs[j].firstChild.textContent);					// store the labels text	NOTE: '||' is for MS compatibility

					if (LIs[j].className.indexOf('liSub') == -1) { Parent=text; Child=''; } else { Child=' '+text; }	// obtains the full category name to compare against
					if (Parent+Child == c[i].getAttribute("cat")) {								// if we have found the corresponding line to the iterated category, then...
						if (LIs[j].childNodes[1].type.indexOf('select') == -1 || c[i].getAttribute("cat") == 'Assigned') {		//   if the associated object is NOT a select box -OR- we are dealing with the 'Assigned' category, then store the returned values
							Old = (c[i].getAttribute("old") != '') ? c[i].getAttribute("old") : '&minus;';
							New = c[i].getAttribute("new");
						} else {											//   otherwise object is a <select> so lets get values for the column
							var Elm = LIs[j].childNodes[1];
							for (var k=0; k<Elm.options.length; k++) {
								if (Elm.options[k].value == c[i].getAttribute("old")) { Old = Elm.options[k].text; }
								if (Elm.options[k].value == c[i].getAttribute("new")) { New = Elm.options[k].text; }
								if (Old != '' && New != '') { break; }						// once we get both values, we can quit this loop
							}
							if (Old == '') { Old = '&minus;'; }
						}
						break;
					}
				}

				HTML += "<tr><td class='tdCol1'>"+c[i].getAttribute("date").substr(0,10)+"</td><td class='tdCol2'>"+name+"</td><td class='tdCol3'>"+c[i].getAttribute("cat")+"</td><td class='tdCol4'>"+Old+"</td><td class='tdCol5'>"+New+"</td></tr>";
				Old='';							// reset the values
				New='';
			}
			document.getElementById('tblContent').innerHTML = HTML;

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function initDiscussion(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqDiscussion,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=init&target=discussion&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initDiscussion('succ',"+intIssue+");","initDiscussion('fail',"+intIssue+");","initDiscussion('busy',"+intIssue+");","initDiscussion('timeout',"+intIssue+");","initDiscussion('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initDiscussion('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initDiscussion('req',intIssue);
			break;
		case "succ":
			var by = '';
			var css = '';
			var html = '';
			var name = '';
			var post = '';
			var d = XML.getElementsByTagName("discussion").item(0);
			var p = d.getElementsByTagName("post");

			for (var i=0; i<p.length; i++) {
				var D = p[i].getElementsByTagName("desc").item(0);		// store the description of the post
				(i%2 == 0) ? css='cssEven' : css='cssOdd';

				// make changes in the received post
				post = D.firstChild.data.replace(/(\r\n|\n|\r)/g,"<br />");	// WARNING: this MUST come above the below <pre> replacement!!!
				post = post.replace(/(&lt;\/pre&gt;)(<br \/>){2}/gi,"</pre><br />");		// replaces the double trailing "<br />" after the closing "</pre>" into a single one for proper spacing
				post = post.replace(/(&lt;pre&gt;)(<br \/>){0,1}/gi,"<pre>");
				post = post.replace(/&lt;\/pre&gt;/gi,"</pre>");

				by = p[i].getAttribute("by").split('|');
				if (by[4] != '') { name=by[4]; }
				else if (by[2] != '') { name=by[1]+" "+by[2]; }
				else { name=by[1]; }

				html += "<span class='"+css+"'>" +
					"<h3>"+name+" @ "+p[i].getAttribute("date")+" UTC</h3>";
				html += post+'<br />';
				if (p[i].getElementsByTagName("file").length) {
					var f = p[i].getElementsByTagName("file");

					html += "<div class='divFiles'>" +			//  id='divDiscussionUploads'
						"FILE(S): <a target='_blank' href='data/issues/"+d.getAttribute("id")+"/Discussion/"+p[i].getAttribute("id")+"/"+escape(f[0].firstChild.data)+"'>"+f[0].firstChild.data+"</a>";
					for (var j=1; j<f.length; j++)
						{ html += ", <a target='_blank' href='data/issues/"+d.getAttribute("id")+"/Discussion/"+p[i].getAttribute("id")+"/"+escape(f[j].firstChild.data)+"'>"+f[j].firstChild.data+"</a>"; }
					html += "</div>";
				}
				if (i == p.length-1 && gbl_nameUser == by[3]) {		// if we are adding the last entry for this section -AND- the entry belongs to the current user, then include the ability to upload!
					html += "<input type='button' id='btnDiscussionUpload' value='Upload' class='button' data-post='"+p[i].getAttribute("id")+"' onclick=\"Path='Discussion/"+p[i].getAttribute("id")+"'; Category='Discussion'; adjUpload();\" />&nbsp;";
				}
				html += "</span>";
			}

			if (document.getElementById('hidSID').value != '')		// if the user is logged in, then...
				{ html += "<form action='' id='formDiscussion'><textarea id='txtDiscussion' class='textbox' rows='5' onFocus=\"if(this.value=='My Reply'){this.value='';}\" onBlur=\"if(this.value==''){this.value='My Reply';}\" onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">My Reply</textarea><span class='spanFooter'><input type='button' id='btnDiscussion' value='Save' class='button' onClick=\"saveDiscussion('req',document.getElementById('lblIssue').innerHTML);\" /><label>NOTE: Surround preformatted content with &lt;pre&gt;...&lt;/pre&gt; tags. Also after posting you can upload files.</label></span></form>"; }

			document.getElementById('divSrc0').innerHTML = html;

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveDiscussion(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqDiscussion,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=discussion&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formDiscussion','','','','',"saveDiscussion('succ',"+intIssue+");","saveDiscussion('fail',"+intIssue+");","saveDiscussion('busy',"+intIssue+");","saveDiscussion('timeout',"+intIssue+");","saveDiscussion('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveDiscussion('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveDiscussion('req',intIssue);
			break;
		case "succ":
			document.getElementById('divSrc0').innerHTML = '';			// blank out the prior dialog
			initDiscussion('req',document.getElementById('lblIssue').innerHTML);	// now refresh it
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function initEngineering(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqEngineering,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=init&target=engineering&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initEngineering('succ',"+intIssue+");","initEngineering('fail',"+intIssue+");","initEngineering('busy',"+intIssue+");","initEngineering('timeout',"+intIssue+");","initEngineering('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initEngineering('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initEngineering('req',intIssue);
			break;
		case "succ":
			var by = '';
			var css = '';
			var html = '';
			var name = '';
			var post = '';
			var e = XML.getElementsByTagName("engineering").item(0);
			var p = e.getElementsByTagName("post");

			for (var i=0; i<p.length; i++) {
				var d = p[i].getElementsByTagName("desc").item(0);		// store the description of the post
				(i%2 == 0) ? css='cssEven' : css='cssOdd';

				// make changes in the received post
				post = d.firstChild.data.replace(/(\r\n|\n|\r)/g,"<br />");	// WARNING: this MUST come above the below <pre> replacement!!!
				post = post.replace(/(&lt;\/pre&gt;)(<br \/>){2}/gi,"</pre><br />");		// replaces the double trailing "<br />" after the closing "</pre>" into a single one for proper spacing
				post = post.replace(/(&lt;pre&gt;)(<br \/>){0,1}/gi,"<pre>");
				post = post.replace(/&lt;\/pre&gt;/gi,"</pre>");

				by = p[i].getAttribute("by").split('|');
				if (by[4] != '') { name=by[4]; }
				else if (by[2] != '') { name=by[1]+" "+by[2]; }
				else { name=by[1]; }

				html += "<span class='"+css+"'>" +
					"<h3>"+name+" @ "+p[i].getAttribute("date")+" UTC</h3>";
				html += post+'<br />';
				if (p[i].getElementsByTagName("file").length) {
					var f = p[i].getElementsByTagName("file");

					html += "<div class='divFiles'>" +			//  id='divEngineeringUploads'
						"FILE(S): <a target='_blank' href='data/issues/"+e.getAttribute("id")+"/Engineering/"+p[i].getAttribute("id")+"/"+escape(f[0].firstChild.data)+"'>"+f[0].firstChild.data+"</a>";
					for (var j=1; j<f.length; j++)
						{ html += ", <a target='_blank' href='data/issues/"+e.getAttribute("id")+"/Engineering/"+p[i].getAttribute("id")+"/"+escape(f[j].firstChild.data)+"'>"+f[j].firstChild.data+"</a>"; }
					html += "</div>";
				}
				if (i == p.length-1 && gbl_nameUser == by[3]) {		// if we are adding the last entry for this section -AND- the entry belongs to the current user, then include the ability to upload!
					html += "<input type='button' id='btnEngineeringUpload' value='Upload' class='button' data-post='"+p[i].getAttribute("id")+"' onclick=\"Path='Engineering/"+p[i].getAttribute("id")+"'; Category='Engineering'; adjUpload();\" />&nbsp;";
				}
				html += "</span>";
			}

			if (document.getElementById('hidSID').value != '')		// if the user is logged in, then...
				{ html += "<form action='' id='formEngineering'><textarea id='txtEngineering' class='textbox' rows='5' onFocus=\"if(this.value=='Engineering information...'){this.value='';}\" onBlur=\"if(this.value==''){this.value='Engineering information...';}\" onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">Engineering information...</textarea><span class='spanFooter'><input type='button' id='btnEngineering' value='Save' class='button' onClick=\"saveEngineering('req',document.getElementById('lblIssue').innerHTML);\" /><label>NOTE: Surround preformatted content with &lt;pre&gt;...&lt;/pre&gt; tags. Also after posting you can upload files.</label></span></form>"; }

			document.getElementById('divSrc1').innerHTML = html;

			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveEngineering(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqEngineering,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=engineering&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formEngineering','','','','',"saveEngineering('succ',"+intIssue+");","saveEngineering('fail',"+intIssue+");","saveEngineering('busy',"+intIssue+");","saveEngineering('timeout',"+intIssue+");","saveEngineering('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveEngineering('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveEngineering('req',intIssue);
			break;
		case "succ":
			document.getElementById('divSrc1').innerHTML = '';			// blank out the prior dialog
			initEngineering('req',document.getElementById('lblIssue').innerHTML);	// now refresh it
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}




function initResolution(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=init&target=resolution&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'','','','','',"initResolution('succ',"+intIssue+");","initResolution('fail',"+intIssue+");","initResolution('busy',"+intIssue+");","initResolution('timeout',"+intIssue+");","initResolution('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			initResolution('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			initResolution('req',intIssue);
			break;
		case "succ":
			var css = '';
			var html = '';
			var login = false;
			var s = XML.getElementsByTagName("summary");
			var c = XML.getElementsByTagName("cause");
			var r = XML.getElementsByTagName("resolution");
			var w = XML.getElementsByTagName("workaround");
			var a = XML.getElementsByTagName("affected");
			var f = XML.getElementsByTagName("references");

			if (document.getElementById('hidSID').value != '') { login=true; }

			// add in the KB and Report links
			html += "<ul class='links'>" +
				"	<li><a href='default.php?kb="+s[0].getAttribute("issue")+"' target='_blank'><img src='home/"+gbl_nameUser+"/imgs/tracker.link.png' /> Knowledge Base (KB) Article</a><input type='textbox' id='hidKB' class='textbox' value='"+window.location.href.substring(0, window.location.href.lastIndexOf('/'))+"/default.php?kb="+s[0].getAttribute("issue")+"' onClick=\"copy2Clipboard('hidKB')\" />" +
				"	<li><a href='default.php?report="+s[0].getAttribute("issue")+"' target='_blank'><img src='home/"+gbl_nameUser+"/imgs/tracker.link.png' /> Issue Report (RE) Article</a><input type='textbox' id='hidRE' class='textbox' value='"+window.location.href.substring(0, window.location.href.lastIndexOf('/'))+"/default.php?report="+s[0].getAttribute("issue")+"' onClick=\"copy2Clipboard('hidRE')\" />" +
				"</ul>";

			// fill in all the other sections
			if (s[0].firstChild) { var S = s[0].firstChild.data; } else { var S = ''; }
			html += "<form action='' id='formSummary'><span class='cssEven'>";
			if (! login) {
				html += "<h3>Summary</h3>"+S;
			} else {
				html += "<input type='button' id='btnSummary' value='Save' class='button' onClick=\"saveSummary('req',document.getElementById('lblIssue').innerHTML);\" /><h3>Summary</h3>";
				html += "<textarea id='txtSummary' class='textbox' onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">"+S+"</textarea>";
			}
			html += "</span></form>";

			if (c[0].firstChild) { var C = c[0].firstChild.data; } else { var C = ''; }
			html += "<form action='' id='formCause'><span class='cssOdd'>";
			if (! login) {
				html += "<h3>Cause</h3>"+C;
			} else {
				html += "<input type='button' id='btnCause' value='Save' class='button' onClick=\"saveCause('req',document.getElementById('lblIssue').innerHTML);\" /><h3>Cause</h3>";
				html += "<textarea id='txtCause' class='textbox' onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">"+C+"</textarea>";
			}
			html += "</span></form>";

			if (r[0].getElementsByTagName('desc')[0].firstChild) { var R = r[0].getElementsByTagName('desc')[0].firstChild.data; } else { var R = ''; }
			html += "<form action='' id='formResolution'><span class='cssEven'>";
			if (! login) {
				html += "<h3>Resolution</h3>"+R;
			} else {
				html += "<input type='button' id='btnResolution' value='Save' class='button space' onClick=\"saveResolution('req',document.getElementById('lblIssue').innerHTML);\" /><input type='button' id='btnResolutionUpload' value='Upload' class='button' data-post='"+s[0].getAttribute("issue")+"' onclick=\"Path='Resolution'; Category='Resolution'; alert('hello'); adjUpload();\" /><h3>Resolution</h3>";
				html += "<textarea id='txtResolution' class='textbox' onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">"+R+"</textarea>";
			}
			if (r[0].getElementsByTagName("file").length) {
				var RF = r[0].getElementsByTagName("file");		// we will ONLY have 1 file
				html += "<div class='center'>Download the <a target='_blank' href='data/issues/"+s[0].getAttribute("issue")+"/Resolution/"+escape(RF[0].firstChild.data)+"'>Automated Fix</a></div>";
			}
			html += "</span></form>";

			if (w[0].firstChild) { var W = w[0].firstChild.data; } else { var W = ''; }
			html += "<form action='' id='formWorkaround'><span class='cssOdd'>";
			if (! login) {
				html += "<h3>Workaround(s)</h3>"+W;
			} else {
				html += "<input type='button' id='btnWorkaround' value='Save' class='button' onClick=\"saveWorkaround('req',document.getElementById('lblIssue').innerHTML);\" /><h3>Workaround</h3>";
				html += "<textarea id='txtWorkaround' class='textbox' onKeyUp=\"if(\$(this).hasScrollBar()){while(\$(this).hasScrollBar()){this.rows+=1;} \$(this).scrollTop(\$(this).scrollHeight);}\">"+W+"</textarea>";
			}
			html += "</span></form>";

			html += "<form action='' id='formAffected'><span class='cssEven'>";
			if (! login) {
				html += "<h3>Affected</h3>";
				html += "<ul id='ulAffected'>";
				for (var i=0; i<a.length; i++) { html += "<li>" + a[i].firstChild.data; }
				html += "</ul>";
			} else {
				html += "<input type='button' id='btnAffected' value='Save' class='button space' onClick=\"saveAffected('req',document.getElementById('lblIssue').innerHTML);\" /><input type='button' id='btnAffectedAdd' value='Add' class='button' onClick=\"addAffected();\" /><h3>Affected</h3>";
				html += "<ul id='ulAffected'>";
				for (var i=0; i<a.length; i++) { html += "<li><input type='textbox' id='txtAffected"+a[i].getAttribute("id")+"' maxlength='128' class='textbox' value=\""+a[i].firstChild.data+"\" onBlur=\"validate(this,null,'![=<>;]','Affected',1);\" style='border: 2px solid #fff;' />"; }	// NOTE: had to include the 'style' info here due to FF not rendering it correctly for some reason
				html += "</ul>";
			}
			html += "</span></form>";

			html += "<form action='' id='formReferences'><span class='cssOdd'>";
			if (! login) {
				html += "<h3>References</h3>";
				html += "<ul id='ulReferences'>";
				for (var i=0; i<f.length; i++) { html += "<li><a href='"+f[i].getAttribute("uri")+"'>" + f[i].firstChild.data; }
				html += "</ul>";
			} else {
				html += "<input type='button' id='btnReferences' value='Save' class='button space' onClick=\"saveReferences('req',document.getElementById('lblIssue').innerHTML);\" /><input type='button' id='btnReferencesAdd' value='Add' class='button' onClick=\"addReference();\" /><h3>References</h3>";
				html += "<ul id='ulReferences'>";
				for (var i=0; i<f.length; i++) { html += "<li><input type='textbox' id='txtReferences"+f[i].getAttribute("id")+"' maxlength='128' placeholder='Article Title' class='textbox half' value=\""+f[i].firstChild.data+"\" onBlur=\"validate(this,null,'![=<>;]','Article Title',1);\" /><input type='textbox' id='txtReferencesURI"+f[i].getAttribute("id")+"' maxlength='128' placeholder='http://' class='textbox half' value=\""+f[i].getAttribute("uri")+"\" onBlur=\"validate(this,null,'[^a-zA-Z0-9%?&\\\\/=:\\\\._\\\\-]','Reference URI',1);\" />"; }
				html += "</ul>";
			}
			html += "</span></form>";

			document.getElementById('divSrc2').innerHTML = html;

			var e = document.getElementById('txtSummary');
			i=0;						// resets the variable for use below
			while (e.clientHeight < e.scrollHeight) {	// resize the textarea if it has a scrollbar		this does NOT seem to work in browsers for some reason
				e.style.height = (e.scrollHeight + 15)+"px";
				if (i > 10) { break; }
				i++;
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


function saveSummary(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=summary&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formSummary','','','','',"saveSummary('succ',"+intIssue+");","saveSummary('fail',"+intIssue+");","saveSummary('busy',"+intIssue+");","saveSummary('timeout',"+intIssue+");","saveSummary('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveSummary('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveSummary('req',intIssue);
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


function saveCause(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=cause&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formCause','','','','',"saveCause('succ',"+intIssue+");","saveCause('fail',"+intIssue+");","saveCause('busy',"+intIssue+");","saveCause('timeout',"+intIssue+");","saveCause('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveCause('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveCause('req',intIssue);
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


function saveResolution(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=resolution&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formResolution','','','','',"saveResolution('succ',"+intIssue+");","saveResolution('fail',"+intIssue+");","saveResolution('busy',"+intIssue+");","saveResolution('timeout',"+intIssue+");","saveResolution('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveResolution('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveResolution('req',intIssue);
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


function saveWorkaround(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=workaround&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formWorkaround','','','','',"saveWorkaround('succ',"+intIssue+");","saveWorkaround('fail',"+intIssue+");","saveWorkaround('busy',"+intIssue+");","saveWorkaround('timeout',"+intIssue+");","saveWorkaround('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveWorkaround('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveWorkaround('req',intIssue);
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


function saveAffected(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=affected&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formAffected','','','','',"saveAffected('succ',"+intIssue+");","saveAffected('fail',"+intIssue+");","saveAffected('busy',"+intIssue+");","saveAffected('timeout',"+intIssue+");","saveAffected('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveAffected('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveAffected('req',intIssue);
			break;
		case "succ":
			var Items = XML.getElementsByTagName("item");

			for (var i=0; i<Items.length; i++)		// rename the elements id value so it can now be updated (instead of creating another db record)
				{ document.getElementById('newAffected'+Items[i].getAttribute('old')).id = 'txtAffected'+Items[i].getAttribute('new'); }
			break;
		case "fail":
			// no reason to display anything because the server-side script will handle the message
			break;
		case "inactive":
			// no reason to display anything because this section isn't applicable to this function
			break;
	}
}


function saveReferences(strAction,intIssue) {
	switch(strAction) {
		case "req":
			ajax(reqResolution,4,'post',gbl_uriProject+"code/tracker.issue.php",'action=save&target=references&issue='+intIssue+'&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value),'formReferences','','','','',"saveReferences('succ',"+intIssue+");","saveReferences('fail',"+intIssue+");","saveReferences('busy',"+intIssue+");","saveReferences('timeout',"+intIssue+");","saveReferences('inactive',"+intIssue+");");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			saveReferences('req',intIssue);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			saveReferences('req',intIssue);
			break;
		case "succ":
			var Items = XML.getElementsByTagName("item");

			for (var i=0; i<Items.length; i++) {		// rename the elements id value so it can now be updated (instead of creating another db record)
				document.getElementById('newReferences'+Items[i].getAttribute('old')).id = 'txtReferences'+Items[i].getAttribute('new');
				document.getElementById('newReferencesURI'+Items[i].getAttribute('old')).id = 'txtReferencesURI'+Items[i].getAttribute('new');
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


function addAffected() {
// adds a textbox to the "Affected" section of the form
	var ul = document.getElementById('ulAffected');
	var li = document.createElement("li");			// create a new <li>
	var count = Math.floor(Math.random() * 10000) + 1;

	li.innerHTML="<input type='textbox' id='newAffected"+count+"' maxlength='128' class='textbox' onBlur=\"validate(this,null,'![=<>;]','Affected',1);\" />";
	ul.appendChild(li);					// otherwise, append the new <li> to the END of the <ul> list
}


function addReference() {
// adds a textbox to the "Reference" section of the form
	var ul=document.getElementById('ulReferences');
	var li=document.createElement("li");			// create a new <li>
	var count = Math.floor(Math.random() * 10000) + 1;

	li.innerHTML="<input type='textbox' id='newReferences"+count+"' maxlength='128' placeholder='Article Title' class='textbox half' onBlur=\"validate(this,null,'![=<>;]','Article Title',1);\" /><input type='textbox' id='newReferencesURI"+count+"' maxlength='128' placeholder='https://' class='textbox half' onBlur=\"validate(this,null,'[^a-zA-Z0-9%?&\/=:\._\-]','Reference URI',1);\" />";
	ul.appendChild(li);					// otherwise, append the new <li> to the END of the <ul> list
}


function adjUpload() {
// if the 'upload' button from the "Resolution/Engineering" tab was clicked, make sure the screen layout is correct...
	if (parseInt($('#divSocial').css('top').replace("px","")) > 0) {		// if the 'header' is exposed, then...
		document.getElementById('lblTitle').click();				//   restore the screen to its pre-upload view
	} else {									// otherwise, we will need to expose the 'header' and display the 'dropbox' element
		if ($('#divTitle').css('border-bottom-left-radius') !== '0px') {
			$('#divTitle').css('border-bottom-left-radius', '0');
			$('#divTitle').css('border-bottom-right-radius', '0');
		}
		
		$('#dropbox').fadeToggle('slow');
		
		$('#divTabs').hide('slow');			// hide the tabs so the user stays on the tab currently viewed while uploading

		$('#divSocial').animate({
			top: parseInt($('#divSocial').css('top').replace("px","")) > 0 ? 0: 370
		}, {
			duration: 'slow',
			complete: function(){
				if ($('#divSocial').css('top') === '0px') {
					$('#divTitle').css('border-bottom-left-radius', '0.5em');
					$('#divTitle').css('border-bottom-right-radius', '0.5em');
				}
			}
		});
	}
}


function addUpload(strFile) {
// this is a supplemental function (to _filedrop.js) that will associate the just-uploaded file with the posting
	// LEFT OFF - implement this function
}


function clearAssigned() {
// clears the search results box
	document.getElementById('txtAssigned').value='';
	document.getElementById('hidAssigned').value='0';
	document.getElementById('lstMatches').style.display='none';
}




// AUTO-EXECUTE CALLS UPON THIS FILE BEING LOADED INTO THE DOM				see last answer on http://stackoverflow.com/questions/8586446/dynamically-load-external-javascript-file-and-wait-for-it-to-load-without-usi

