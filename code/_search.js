// _search.js	Used to process Google-style search results
//
// Created	2019/07/18 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
// Updated	2019/07/18 by Dave Henderson (dhenderson@cliquesoft.org or support@cliquesoft.org)
//
// Unless a valid Cliquesoft Private License (CPLv1) has been purchased for your
// device, this software is licensed under the Cliquesoft Public License (CPLv2)
// as found on the Cliquesoft website at www.cliquesoft.org.
//
// This program is distributed in the hope that it will be useful, but WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
// FOR A PARTICULAR PURPOSE. See the appropriate Cliquesoft License for details.


var Search4Results;				// used by the ajax() call
var iSearch4Results = 0;			// used to indicate we need to erase or retain any previously added results from the list




function search4Results(sAction,sScript,sQuery,Value,Results,bNew) {
// Submits a search request for matching records in a Google-style fashion.
// sAction	the string indicating which action to take: b(usy), f(ailure), i(nactive), r(equest), s(uccess), t(imeout)		< this is typically called with 'req' to begin the ajax request
// sScript	the string indicating the server-side script to call for processing
// sQuery	the string defining the entire query to pass to the server-side script (do NOT include preceeding '&' character)
// Value	the objects' name (or object itself) containing the query to search for in the database					< this is typically the <textbox> that the user is typing in the value to match
// Results	the objects' name (or object itself) to store all the matching result values in						< this is typically the <select> that will show automatically with the results
// bNew		the boolean value indicating whether the 'Create New Record' value is included in the results list or not
//
// Sample Return XML:
// <s>
//	<xml>
//		<result id='1234'>matched result 1</result>
//		<result id='2345'>matched result 2</result>
//		...
//	</xml>
// </s>
	if (sAction != 'req') { iSearch4Results = 0; }						// indicate to continue listing any results already returned
   	var ElmResults = (typeof Results === "object") ? Results : document.getElementById(Results);
   	var ElmValue = (typeof Value === "object") ? Value : document.getElementById(Value);

	switch(sAction) {
		case "r":
			iSearch4Results = 1;							// indicate we have a new search with (possibly different) results
			ElmResults.options.length = 0;						// remove any existing options from the listing

			ajax(Search4Results,4,'post',sScript,sQuery+'&value='+ElmValue.value,'','','','','',function(){search4Results('s',sScript,sQuery,ElmValue,ElmResults,bNew);},function(){search4Results('f',sScript,sQuery,ElmValue,ElmResults,bNew);},function(){search4Results('b',sScript,sQuery,ElmValue,ElmResults,bNew);},function(){search4Results('t',sScript,sQuery,ElmValue,ElmResults,bNew);},function(){search4Results('i',sScript,sQuery,ElmValue,ElmResults,bNew);});
			break;
		case "s":
			if (ElmValue.value=='' || iSearch4Results == 1) { return false; }	// if the user cleared the value from the textbox -OR- a new search has been made, then exit now

			var r = XML.getElementsByTagName("result");

			ElmResults.style.display = 'inline-block';				// show the results <select> object so the user can pick an item from the list
			ElmResults.options.length = 0;						// remove any existing options from the listing
			if (bNew) { Add2List(ElmResults,'',"-CREATE A NEW RECORD-",1,1,0); }	// add a default item so the user can create a new database record
			for (var i=0; i<r.length; i++)						// now add all the returned results
				{ Add2List(ElmResults,r[i].getAttribute('id'),r[i].firstChild.data,1,1,0); }
			break;
		case "t":
			if (!confirm("The request timed out communicating with the\nserver. Would you like to retry?")) {return 0;}
			search4Results('req',sScript,sQuery,ElmValue,ElmResults,bNew);
			break;
		case "b":
			if (!confirm("There was already a request being processed.\nWould you like to retry?")) {return 0;}
			search4Results('req',sScript,sQuery,ElmValue,ElmResults,bNew);
			break;
		case "f":
			break;
		case "i":
			break;
	}
}


function selectMatch(Index,Text,Results,Callback) {
// Makes form adjustments when one of the options in the Google-style results listbox is clicked.
// Index	the objects' name (or object itself) to store the index value of the selected item within the results			< this is typically the hidden form object
// Text		the objects' name (or object itself) to store the text value of the selected item within the results			< this is typically the <textbox> that was being typed into
// Results	the objects' name (or object itself) to store all the matching result values in						< this is typically the <select> that will show automatically with the results
// Callback	the functions' name (or anonymous function) passed to call once the user has selected a result from the list		< this typically will fill in a form or value with the selection from the results
   	var ElmIndex = (typeof Index === "object") ? Index : document.getElementById(Index);
   	var ElmText = (typeof Text === "object") ? Text : document.getElementById(Text);
   	var ElmResults = (typeof Results === "object") ? Results : document.getElementById(Results);

	if (ElmResults.value == '') {				// if the user selected "-CREATE A NEW RECORD-", then make the matching <select> disappear
		ElmResults.style.display='none';
		return true;
	}

	ElmIndex.value = ElmResults.options[ElmResults.selectedIndex].value;
	ElmText.value = ElmResults.options[ElmResults.selectedIndex].text;
	ElmResults.options.length = 0;				// blank out all the options to not pollute future matches
	ElmResults.style.display = 'none';			// hide the matches listbox now that a selection has been made

	if (typeof Callback === "function") { Callback(); } else if (Callback != '') { eval(Callback); }
}

