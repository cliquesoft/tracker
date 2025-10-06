// _filedrop.js	the associated javascript for the filedrop upload plugin
//
// Created	2014-06-16 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019-10-15 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.




function initFileDrop(strFileDrop,strCheckID,strCheckVal,strPath,strPathExt,intRename) {
// initializes a filedrop instance within the opened module
// strFileDrop	the id of the filedrop instance that needs to initialized
// strCheckID	the id of the form object that needs to have a value (strCheckVal) checked before allowing uploads; blank disables
// strCheckVal	the default value of the form object (strCheckID) that prevents uploads
// strPath	the path where the uploads are going to be stored (this needs to be pre-escaped)
// strPathExt	the name of the form object(s) to extended the strPath by
//		NOTES:
//		- this value can also be used for variable parts of the path!
//		- the values can be strings (as element id's), variables (via '!Variable'), attributes (via 'element>attribute'), or reference a global variable (via '@Variable' for entire path value)
//		- this can contain multiple values separated via the pipe (e.g. 'txtUsername|cmbModule')
// intRename	if the uploaded file should be renamed to match the current epoch (YYYYMMDDhhmmss)
// [callback]	a string or function to call once the upload has been completed	   NOTE: if the value is a string, an included 'FILENAME' value will be replaced by the actual filename just uploaded
	var options = {recreateInput: true, iframe: {url: 'code/_filedrop.php'}};		// Tell FileDrop we can deal with iframe uploads using this URL
	var zone = new FileDrop(strFileDrop, options);				// Attach FileDrop to an area ('zone' is an ID but you can also give a DOM node)
	var CB = '';								// create a default value
	if (arguments.length == 7) { CB=arguments[6]; }				// if a callback was passed (no matter as a string or function), then store it

	// Do something when a user chooses or drops a file:
	zone.event('send', function(files) {
		// if a value was passed to check -AND- only allow uploads if a module record is loaded...
		if (strCheckID != '') {
			if (document.getElementById(strCheckID).type == "text") {
				if (document.getElementById(strCheckID).value == strCheckVal) {
					alert("You must enter a value before uploads are allowed.");
					return false;
				}
			} else if (document.getElementById(strCheckID).type == "select" || document.getElementById(strCheckID).type == "select-one" || document.getElementById(strCheckID).type == "select-multiple") {
				if (document.getElementById(strCheckID).selectedIndex == strCheckVal) {
					alert("You must select a record before uploads are allowed.");
					return false;
				}
			}
		}

		// if we've made it here, we're clear to begin uploads!
		files.each(function(file) {							// Depending on browser support files (FileList) might contain multiple items.
			var index = document.getElementById(strFileDrop).getElementsByTagName('div').length - 1;		// this is used so that each file upload is independent

			// create a file upload icon with progress bar in the FileDrop <div>
			document.getElementById(strFileDrop).innerHTML += "<div class='divFileDrop' title=\""+file.name+"\"><img src='home/"+gbl_nameUser+"/imgs/upload.png' /><span id='progressBar"+index+"' class='spanProgressBar'></span></div>"

			// Reset the progress when a new upload starts
			file.event('xhrSend', function(){ fd.byID('progressBar'+index).style.width = 0; })

			// Update progress when browser reports it
			file.event('progress', function(current, total){
				var width = current / total * 100 + '%'
				fd.byID('progressBar'+index).style.width = width;
			})

			// React to errors:
			file.event('error', function(e, xhr){
				alert('The following error has occurred while uploading the file(s):\n\n' + xhr.status + ': ' + xhr.statusText);
			})

			// React on successful AJAX upload:
			file.event('done', function(xhr){
				var NAME = xhr.responseText.substring((xhr.responseText.indexOf("Stored name: ")+13), xhr.responseText.indexOf("\n",xhr.responseText.indexOf("Stored name: ")));

				fd.byID('progressBar'+index).style.width = '100%';		// so the progress bar always ends at 100%
				fd.byID('progressBar'+index).parentNode.title += " > " + NAME;	// append the new filename in the title='' value

				// 'this' here points to fd.File instance that has triggered the event.
				alert('You have successfully uploaded the file(s) with these details:\n\n' + xhr.responseText);

				if (CB != '') {							// if we have a callback function, then...
					if (typeof CB === "function") { CB(); }			//   if we have something like "function(){whatever(a,b,c);}" as this value, then call it!
					else { eval(CB.replace("FILENAME", NAME)); }		//   otherwise, we need to eval because the function was passed as a string (e.g. "whatever(a,b,c)") while replacing any reference to FILENAME with the filename just returned
				}
			});

			// Send the file:
			var ext = '';
			if (strPathExt != '') {
				var obj = strPathExt.split('|');				// if the developer needs to have multiple form object values added to the upload path, then obtain each objects name here
				for (var I=0; I<obj.length; I++) {				// now go through each object and add it's value to the path
					if (obj[I].indexOf('@') == 0)				//   if we need to use a global variable...
						{ ext += eval(obj[I].substring(1)) + '/'; }
					else if (obj[I].indexOf('!') == 0)			//   if we need to use a variable in a '|' separated list...
						{ ext += eval(obj[I].substring(1)) + '/'; }
					else if (obj[I].indexOf('>') > -1)			//   if we need to use an elements' attribute value...
						{ ext += document.getElementById(obj[I].split('>')[0]).getAttribute(obj[I].split('>')[1]) + '/'; }
					else if (document.getElementById(obj[I]).type == "text" || document.getElementById(obj[I]).type == "hidden")
						{ ext += document.getElementById(obj[I]).value + '/'; }
					else if (document.getElementById(obj[I]).type == "select" || document.getElementById(obj[I]).type == "select-one" || document.getElementById(obj[I]).type == "select-multiple")
						{ ext += document.getElementById(obj[I]).options[document.getElementById(obj[I]).selectedIndex].value + '/'; }
				}
			}
			// WARNING:	We can NOT use POST to send additional data since the file stream is using that to send the file.	http://filedropjs.org/#scusdat
			//		As a result, do NOT send any private values as they will be exposed in the URL!!!			+'&username='+encodeURIComponent(document.getElementById('hidUsername').value)+'&SID='+encodeURIComponent(document.getElementById('hidSID').value)
			//		As a work around, do NOT allow access to the upload area if the user is not logged in.
			file.sendTo('code/_filedrop.php?rename='+intRename+'&path='+encodeURIComponent(strPath)+'&ext='+encodeURIComponent(ext));
		});
	});

	// React on successful iframe fallback upload (this is a separate mechanism for proper AJAX upload, hence another handler)
	zone.event('iframeDone', function(xhr){
		var NAME = xhr.responseText.substring((xhr.responseText.indexOf("Stored name: ")+13), xhr.responseText.indexOf("\n",xhr.responseText.indexOf("Stored name: ")));

		alert('You have successfully uploaded the file(s) with these details:\n\n' + xhr.responseText);

		if (CB != '') {									// if we have a callback function, then...
			if (typeof CB === "function") { CB(); }					//   if we have something like "function(){whatever(a,b,c);}" as this value, then call it!
			else { eval(CB.replace("FILENAME", NAME)); }				//   otherwise, we need to eval because the function was passed as a string (e.g. "whatever(a,b,c)") while replacing any reference to FILENAME with the filename just returned
		}
	});

	// A bit of sugar - toggling multiple selection
	fd.addEvent(fd.byID('multiple'), 'change', function(e){
		zone.multiple(e.currentTarget || e.srcElement.checked);
	});
}

