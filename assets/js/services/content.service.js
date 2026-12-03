import { API_CONFIG } from '../config/api.js';
import { fetchContentFile } from '../core/http.js';

export const ContentService = {
  getImportExportContent() {
    return fetchContentFile(API_CONFIG.CONTENT_FILES.IMPORT_EXPORT);
  },
};
