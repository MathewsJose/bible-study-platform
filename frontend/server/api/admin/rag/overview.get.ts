export default defineEventHandler(async (event) => {
  const authorization = getHeader(event, 'authorization');

  if (!authorization?.startsWith('Bearer ') || authorization.length <= 7) {
    throw createError({ statusCode: 401, statusMessage: 'Admin bearer token required.' });
  }

  const config = useRuntimeConfig(event);
  const baseUrl = String(config.knowledgeServiceBaseUrl || '').replace(/\/$/, '');

  if (!baseUrl) {
    throw createError({ statusCode: 503, statusMessage: 'Knowledge Service URL is not configured.' });
  }

  try {
    return await $fetch(`${baseUrl}/api/admin/rag/overview`, {
      headers: { Authorization: authorization },
      timeout: 5000,
    });
  } catch (error: any) {
    const statusCode = error?.response?.status || error?.statusCode || 502;
    throw createError({
      statusCode,
      statusMessage: statusCode === 401 ? 'Admin token was rejected.' : 'Could not load RAG overview.',
    });
  }
});
