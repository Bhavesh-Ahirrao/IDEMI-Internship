/**
 * Google Apps Script for Enquiry Form Backend
 * 
 * INSTRUCTIONS:
 * 1. Create a new Google Sheet.
 * 2. Rename the first sheet to "Enquiry".
 * 3. Add headers in Row 1: Timestamp, Enquiry ID, Full Name, Email, Phone, Course, Batch, Comments.
 * 4. Go to Extensions > Apps Script.
 * 5. Paste this code into Code.gs.
 * 6. Deploy -> New Deployment -> Select type: Web App -> Who has access: Anyone.
 * 7. Copy the Web App URL and paste it into your local script.js file.
 */

function doPost(e) {
  var lock = LockService.getScriptLock();
  try {
    lock.waitLock(30000); // 30 second timeout

    const data = JSON.parse(e.postData.contents);
    const ss = SpreadsheetApp.getActiveSpreadsheet();

    // --- HANDLE ACTION: SEND EMAIL ---
    if (data.action === "sendEmail") {
      const recipient = data.to;
      const subject = data.subject || "Follow-up Notification";
      const body = data.body || "";
      
      if (!recipient || !body) {
        return ContentService.createTextOutput(JSON.stringify({ result: "error", message: "Missing recipient or body" }))
          .setMimeType(ContentService.MimeType.JSON);
      }

      GmailApp.sendEmail(recipient, subject, body);
      
      return ContentService.createTextOutput(JSON.stringify({ result: "success", message: "Email sent successfully" }))
        .setMimeType(ContentService.MimeType.JSON);
    }

    const sheetType = data.sheetType || "Enquiry";
    let sheet = ss.getSheetByName(sheetType);
    
    if (!sheet) {
      sheet = ss.insertSheet(sheetType);
      if (sheetType === "Registration") {
        sheet.appendRow(["Timestamp", "Enrollment No", "Enquiry ID", "Surname", "First Name", "Middle Name", "Father Name", "Mother Name", "DOB", "Gender", "Caste", "Course", "Identity Doc", "Mobile", "Alt Phone", "Address", "Email", "Training Objective", "Photo URL", "Signature URL"]);
      } else {
        sheet.appendRow(["Timestamp", "Enquiry ID", "Date", "Full Name", "Qualification", "Address", "Category", "Mobile", "Home Phone", "Email", "Course", "Preferred Timing", "Reference", "Status", "Enrollment No", "Photo URL", "Signature URL"]);
      }
    }

    // Refresh values AFTER lock is acquired to ensure latest data
    const values = sheet.getDataRange().getValues();
    const headers = values[0].map(h => h.toString().trim());
    let idCol = headers.findIndex(h => h.toLowerCase() === "enquiry id");
    
    // Fallback if index fails but we know it's the Enquiry sheet
    if (sheetType === "Enquiry" && idCol === -1) idCol = 1; 

    // --- HANDLE ACTION: DELETE ---
    if (data.action === "delete" && data.enquiryId && idCol > -1) {
      for (let i = 1; i < values.length; i++) {
        if (values[i][idCol] == data.enquiryId) {
          sheet.deleteRow(i + 1);
          return ContentService.createTextOutput(JSON.stringify({ result: "success", message: "Row deleted" }))
            .setMimeType(ContentService.MimeType.JSON);
        }
      }
      return ContentService.createTextOutput(JSON.stringify({ result: "error", message: "ID not found for deletion" }))
        .setMimeType(ContentService.MimeType.JSON);
    }

    // --- HANDLE ACTION: UPDATE ---
    if (data.action === "update" && data.enquiryId && idCol > -1) {
      for (let i = 1; i < values.length; i++) {
        if (values[i][idCol] == data.enquiryId) {
          // Update any field provided in data that matches a header
          headers.forEach((header, colIdx) => {
            const lowHeader = header.toLowerCase().replace(/[ /?]/g, "_");
            // Check if data has this key (e.g., 'full_name' or 'status')
            if (data[lowHeader] !== undefined) {
              sheet.getRange(i + 1, colIdx + 1).setValue(data[lowHeader]);
            }
          });
          return ContentService.createTextOutput(JSON.stringify({ result: "success", message: "Record updated" }))
            .setMimeType(ContentService.MimeType.JSON);
        }
      }
      return ContentService.createTextOutput(JSON.stringify({ result: "error", message: "ID not found for update" }))
        .setMimeType(ContentService.MimeType.JSON);
    }

    // --- GENERATE ENQUIRY ID IF MISSING (For Enquiry Sheet) ---
    let ENQ_ID = data.enquiryId;
    if (sheetType === "Enquiry" && !ENQ_ID && idCol > -1) {
      const year = new Date().getFullYear();
      const prefix = "ENQ-" + year + "-";
      let maxNum = 0;
      
      if (values.length > 1) {
        for (let i = 1; i < values.length; i++) {
          const cellValue = values[i][idCol];
          if (cellValue && cellValue.toString().includes(prefix)) {
            const numPart = cellValue.toString().split('-').pop();
            const num = parseInt(numPart, 10);
            if (!isNaN(num) && num > maxNum) maxNum = num;
          }
        }
      }
      ENQ_ID = prefix + (maxNum + 1);
      data.enquiryId = ENQ_ID; 
    }

    // --- DEFAULT: APPEND NEW ROW ---
    // Create/Find Upload Folder
    const folderName = sheetType + "_Uploads";
    let folder;
    const folders = DriveApp.getFoldersByName(folderName);
    folder = folders.hasNext() ? folders.next() : DriveApp.createFolder(folderName);

    let photoUrl = "";
    let signatureUrl = "";
    const idForFile = ENQ_ID || "New";

    if (data.photo) photoUrl = saveBase64ToDrive(data.photo, `${data.fullName || 'User'}_Photo_${idForFile}`, folder);
    if (data.signature) signatureUrl = saveBase64ToDrive(data.signature, `${data.fullName || 'User'}_Sign_${idForFile}`, folder);

    const timestamp = new Date();
    let rowData = [];

    if (sheetType === "Registration") {
       rowData = [timestamp, data.enrollmentNo || "", ENQ_ID || "", data.surname || "", data.firstName || "", data.middleName || "", data.fatherName || "", data.motherName || "", data.dob || "", data.gender || "", data.category || "", data.course || "", data.identityDoc || "", data.phoneMobile || "", data.phoneHome || "", data.address || "", data.email || "", data.trainingObjective || "", photoUrl, signatureUrl];
    } else {
       rowData = [timestamp, ENQ_ID || "", data.date || "", data.fullName || "", data.qualification || "", data.address || "", data.category || "", data.phoneMobile || "", data.phoneHome || "", data.email || "", data.course || "", data.preferredTiming || "", data.reference || "", "New (Sheets)", "", photoUrl, signatureUrl];
    }

    sheet.appendRow(rowData);
    return ContentService.createTextOutput(JSON.stringify({ result: "success", enquiryId: ENQ_ID }))
      .setMimeType(ContentService.MimeType.JSON);
      
  } catch (error) {
    return ContentService.createTextOutput(JSON.stringify({ result: "error", error: error.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  } finally {
    lock.releaseLock();
  }
}

/**
 * Decodes Base64 data and saves it to a Drive folder.
 * Returns the URL of the saved file.
 */
function saveBase64ToDrive(base64String, fileName, folder) {
  try {
    const parts = base64String.split(',');
    const contentType = parts[0].split(':')[1].split(';')[0];
    const decodedData = Utilities.base64Decode(parts[1]);
    const blob = Utilities.newBlob(decodedData, contentType, fileName);
    const file = folder.createFile(blob);
    return file.getUrl();
  } catch (e) {
    return "Error saving file: " + e.toString();
  }
}

// Fetch all enquiries from Google Sheets
function doGet(e) {
  try {
    const sheet = SpreadsheetApp.getActiveSpreadsheet().getSheetByName("Enquiry");
    if (!sheet) return ContentService.createTextOutput(JSON.stringify([])).setMimeType(ContentService.MimeType.JSON);
    
    const data = sheet.getDataRange().getValues();
    const headers = data[0].map(h => h.toLowerCase().replace(/[ /?]/g, "_"));
    const rows = data.slice(1);
    
    const json = rows.map(row => {
      const obj = {};
      headers.forEach((header, i) => {
        obj[header] = row[i];
      });
      return obj;
    });

    return ContentService.createTextOutput(JSON.stringify(json))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (error) {
    return ContentService.createTextOutput(JSON.stringify({ error: error.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

/**
 * Run this function MANUALLY in the Apps Script editor
 * to trigger the Google Drive AND Gmail permission popups.
 */
function manualAuthorize() {
  DriveApp.getRootFolder();
  GmailApp.sendEmail(Session.getEffectiveUser().getEmail(), "Technical Authorization", "This email confirms that the Training System has permission to send alerts on your behalf. You can now send follow-up emails from the dashboard.");
}
