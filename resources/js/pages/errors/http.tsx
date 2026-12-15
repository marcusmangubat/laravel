type Props = {
    status: number;
};

const messages: Record<number, string> = {
    403: "You don't have permission to access this page.",
    404: "The page you're looking for could not be found.",
    419: "Your session expired. Sign in again to continue.",
    500: "The server could not complete this request.",
    503: "The service is temporarily unavailable.",
};

export default function HttpError({ status }: Props) {
    return (
        <main className="flex min-h-screen items-center justify-center bg-slate-50 px-6 text-slate-900">
            <section className="w-full max-w-lg border-l-4 border-emerald-700 bg-white p-8 shadow-sm">
                <p className="text-sm font-semibold tracking-widest text-emerald-800">
                    ERROR {status}
                </p>
                <h1 className="mt-3 text-2xl font-semibold">Request failed</h1>
                <p className="mt-2 text-sm leading-6 text-slate-600">
                    {messages[status] ?? "The request could not be completed."}
                </p>
                <a
                    href="/"
                    className="mt-6 inline-flex font-semibold text-emerald-800 underline underline-offset-4"
                >
                    Return to sign in
                </a>
            </section>
        </main>
    );
}
