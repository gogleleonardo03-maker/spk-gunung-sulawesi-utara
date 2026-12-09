
const SUPABASE_URL = "https://avlrairnubtgpmdizeqx.supabase.co";

const SUPABASE_PUBLISHABLE_KEY = "sb_publishable_krQzqNX5SuUPc4bvnAItiw_4IPY1PWd";

window.supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_PUBLISHABLE_KEY
);
