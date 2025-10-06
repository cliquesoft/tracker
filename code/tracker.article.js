// kb.js	Used to store all the javascript code associated with
//		loading a particular KB article
//
// Created	2019/07/22 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019/11/05 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




var reqKB;					// used to request the "Details" content via AJAX


function loadArticle(strAction,intArticle,strType) {
// intArticle	the article number to load
// strType	the type of article: kb, report
	switch(strAction) {
		case "req":
			ajax(reqKB,4,'post',gbl_uriProject+"code/tracker.article.php",'action=load&target=article&username='+escape(document.getElementById('hidUsername').value)+'&SID='+escape(document.getElementById('hidSID').value)+'&article='+intArticle+'&type='+strType,'','','','','',"loadArticle('succ',"+intArticle+",'"+strType+"');","loadArticle('fail',"+intArticle+",'"+strType+"');","loadArticle('busy',"+intArticle+",'"+strType+"');","loadArticle('timeout',"+intArticle+",'"+strType+"');","loadArticle('inactive',"+intArticle+",'"+strType+"');");
			break;
		case "busy":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			loadArticle('req',intArticle,strType);
			break;
		case "timeout":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			loadArticle('req',intArticle,strType);
			break;
		case "succ":
			var d = XML.getElementsByTagName("details")[0];
			var k = XML.getElementsByTagName("kb")[0];
			var a = k.getElementsByTagName("affected");
			var r = k.getElementsByTagName("references");
			var S = k.getElementsByTagName("summary");
			var C = k.getElementsByTagName("cause");
			var R = k.getElementsByTagName("resolution");
			var W = k.getElementsByTagName("workaround");
			var assigned, creator, updater, project, extension;

			// Store permanent values in hidden objects and/or cookies

			// Fill any form objects
			assigned= d.getAttribute("assigned").split('|');
			creator = k.getAttribute("creator").split('|');
			updater = k.getAttribute("updater").split('|');
			project = d.getAttribute("project").split('|');
			extension=d.getAttribute("extension").split('|');

			document.getElementById('divPage').getElementsByTagName('h1')[0].innerHTML = d.firstChild.data;
			if (strType == 'kb')
				{ document.getElementById('divPage').getElementsByTagName('h3')[0].innerHTML = '[KB'+d.getAttribute("uid")+']'; }
			else
				{ document.getElementById('divPage').getElementsByTagName('h3')[0].innerHTML = '[RE'+d.getAttribute("uid")+']'; }

			document.getElementById('tblProject').rows[0].cells[1].innerHTML = k.getAttribute("created");
			document.getElementById('tblProject').rows[0].cells[3].innerHTML = project[1] + ' ' + (d.getAttribute("pv") == '' ? '' : '['+d.getAttribute("pv")+']');

			document.getElementById('tblProject').rows[1].cells[1].innerHTML = creator[1];
			document.getElementById('tblProject').rows[1].cells[3].innerHTML = (extension[1] == '' ? 'None' : extension[1]) + ' ' + (d.getAttribute("ev") == '' ? '' : '['+d.getAttribute("ev")+']');

			document.getElementById('tblProject').rows[2].cells[1].innerHTML = k.getAttribute("updated");
			document.getElementById('tblProject').rows[2].cells[3].innerHTML = d.getAttribute("type");

			document.getElementById('tblProject').rows[3].cells[1].innerHTML = updater[1];
			document.getElementById('tblProject').rows[3].cells[3].innerHTML = d.getAttribute("severity");

			document.getElementById('tblProject').rows[4].cells[1].innerHTML = assigned[1];
			document.getElementById('tblProject').rows[4].cells[3].innerHTML = d.getAttribute("status");

			for (var i=0; i<a.length; i++) {
				var ul=document.getElementById('ulAffected');
				var li=document.createElement("li");			// create a new <li>

				if (a[i].firstChild) {
					li.innerHTML=a[i].firstChild.data;
					ul.appendChild(li);				// otherwise, append the new <li> to the END of the <ul> list
				}
			}

			for (var i=0; i<r.length; i++) {
				var tbl=document.getElementById('tblReferences');
				var row=tbl.insertRow(-1);				// create a new <tr>
				var cell1 = row.insertCell(0);				// create a new <td>
				var cell2 = row.insertCell(1);

				if (r[i].firstChild) {
					cell1.innerHTML=r[i].firstChild.data;
					cell2.innerHTML="<a href='"+r[i].getAttribute('uri')+"' target='_new'>"+r[i].getAttribute('uri')+"</a>";
				}
			}

			if (S[0].firstChild) { document.getElementById('divSummary').innerHTML = "<p class='article'>"+(S[0].firstChild.data.replace(/\n\n/g, "</p><p class='article'>").replace(/\n/g, "<br />"))+"</p>"; }
			if (C[0].firstChild) { document.getElementById('divCause').innerHTML = "<p class='article'>"+(C[0].firstChild.data.replace(/\n\n/g, "</p><p class='article'>").replace(/\n/g, "<br />"))+"</p>"; }
			if (R[0].getElementsByTagName("desc")[0].firstChild) { document.getElementById('divResolution').innerHTML = "<p class='article'>"+(R[0].getElementsByTagName("desc")[0].firstChild.data.replace(/\n\n/g, "</p><p class='article'>").replace(/\n/g, "<br />"))+"</p>"; }
			if (R[0].getElementsByTagName("file").length)
				{ document.getElementById('divResolution').innerHTML += "<div class='download'>Download the <a target='_blank' href='data/issues/"+R[0].getAttribute("id")+"/Resolution/"+escape(R[0].getElementsByTagName("file")[0].firstChild.data)+"'>Automated Fix</a></div>"; }
			if (W[0].firstChild) { document.getElementById('divWorkaround').innerHTML = "<p class='article'>"+(W[0].firstChild.data.replace(/\n\n/g, "</p><p class='article'>").replace(/\n/g, "<br />"))+"</p>"; }

			if (strType == 'report') {
				var by = '';
				var css = '';
				var html = '';
				var name = '';
				var post = '';
				var d = XML.getElementsByTagName("discussion").item(0);
				var p = d.getElementsByTagName("post");

				for (var i=0; i<p.length; i++) {
					var D = p[i].getElementsByTagName("desc").item(0);		// store the description of the post
					(i%2 == 0) ? css='even' : css='odd';

					// make changes in the received post
					post = D.firstChild.data.replace(/(\r\n|\n|\r)/g,"<br />");	// WARNING: this MUST come above the below <pre> replacement!!!
					post = post.replace(/(&lt;\/pre&gt;)(<br \/>){2}/gi,"</pre><br />");		// replaces the double trailing "<br />" after the closing "</pre>" into a single one for proper spacing
					post = post.replace(/(&lt;pre&gt;)(<br \/>){0,1}/gi,"<pre>");
					post = post.replace(/&lt;\/pre&gt;/gi,"</pre>");

					by = p[i].getAttribute("by").split('|');
					if (by[3] != '') { name=by[3]; }
					else if (by[2] != '') { name=by[1]+" "+by[2]; }
					else { name=by[1]; }

					html += "<span class='"+css+"'>" +
						"<h3>"+name+" @ "+p[i].getAttribute("date")+" UTC</h3>" +
						post+'<br />';
					if (p[i].getElementsByTagName("file").length) {
						var f = p[i].getElementsByTagName("file");

						html += "<div class='divFiles'>" +
							"FILE(S): <a target='_blank' href='data/issues/"+d.getAttribute("id")+"/Discussion/"+p[i].getAttribute("id")+"/"+escape(f[0].firstChild.data)+"'>"+f[0].firstChild.data+"</a>";
						for (var j=1; j<f.length; j++)
							{ html += ", <a target='_blank' href='data/issues/"+d.getAttribute("id")+"/Discussion/"+p[i].getAttribute("id")+"/"+escape(f[j].firstChild.data)+"'>"+f[j].firstChild.data+"</a>"; }
						html += "</div>";
					}
					html += "</span>";
				}
				document.getElementById('divDiscussion').innerHTML = html;


				html = '';
				var post = '';
				var e = XML.getElementsByTagName("engineering").item(0);
				var p = e.getElementsByTagName("post");

				for (var i=0; i<p.length; i++) {
					var d = p[i].getElementsByTagName("desc").item(0);				// store the description of the post
					(i%2 == 0) ? css='even' : css='odd';

					// make changes in the received post
					if (d.firstChild) {
						post = d.firstChild.data.replace(/(\r\n|\n|\r)/g,"<br />");		// WARNING: this MUST come above the below <pre> replacement!!!
						post = post.replace(/(&lt;\/pre&gt;)(<br \/>){2}/gi,"</pre><br />");	// replaces the double trailing "<br />" after the closing "</pre>" into a single one for proper spacing
						post = post.replace(/(&lt;pre&gt;)(<br \/>){0,1}/gi,"<pre>");
						post = post.replace(/&lt;\/pre&gt;/gi,"</pre>");
					} else { post = '&nbsp;'; }

					by = p[i].getAttribute("by").split('|');
					if (by[3] != '') { name=by[3]; }
					else if (by[2] != '') { name=by[1]+" "+by[2]; }
					else { name=by[1]; }

					html += "<span class='"+css+"'>" +
						"<h3>"+name+" @ "+p[i].getAttribute("date")+" UTC</h3>" +
						post+'<br />';
					if (p[i].getElementsByTagName("file").length) {
						var f = p[i].getElementsByTagName("file");

						html += "<div class='divFiles'>" +
							"FILE(S): <a target='_blank' href='data/issues/"+e.getAttribute("id")+"/Engineering/"+p[i].getAttribute("id")+"/"+escape(f[0].firstChild.data)+"'>"+f[0].firstChild.data+"</a>";
						for (var j=1; j<f.length; j++)
							{ html += ", <a target='_blank' href='data/issues/"+e.getAttribute("id")+"/Engineering/"+p[i].getAttribute("id")+"/"+escape(f[j].firstChild.data)+"'>"+f[j].firstChild.data+"</a>"; }
						html += "</div>";
					}
					html += "</span>";
				}
				document.getElementById('divEngineering').innerHTML = html;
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

