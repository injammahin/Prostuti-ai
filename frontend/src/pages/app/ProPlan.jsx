import { useCallback, useEffect, useState } from "react";
import { Link } from "react-router";
import { toast } from "sonner";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
  faBangladeshiTakaSign,
  faCheck,
  faCircleCheck,
  faClock,
  faCopy,
  faCrown,
  faDownload,
  faPaste,
  faHourglassHalf,
  faMobileScreen,
  faPaperPlane,
  faReceipt,
  faRightToBracket,
  faXmark,
} from "@fortawesome/free-solid-svg-icons";
import { PageHeader } from "@/components/shared";
import { Button } from "@/components/ui/button";
import { authApi, proApi } from "@/lib/api";
import { useApp } from "@/lib/app-context";
import { useSeo } from "@/lib/seo";
import { cn } from "@/lib/utils";
import { trackPro } from "@/lib/pro-track";
import { PRO_DEFAULT, proPeriod } from "@/lib/pro-price";
import ProReviews from "@/components/ProReviews";
import { faWhatsapp } from "@fortawesome/free-brands-svg-icons";

const FEATURES = [
  [
    "All 103 topics of the 52nd BCS Target, full notes",
    "৫২তম বিসিএস টার্গেটের সব ১০৩টি টপিকের পূর্ণ নোট",
  ],
  [
    "Important parts marked, with why they matter",
    "গুরুত্বপূর্ণ অংশ চিহ্নিত, কেন গুরুত্বপূর্ণ তার কারণসহ",
  ],
  [
    "Questions that came again and again in previous BCS",
    "বিগত বিসিএসে বারবার আসা প্রশ্ন আলাদা করে",
  ],
  [
    "Full subject exams with timer and negative marking",
    "টাইমার ও নেগেটিভ মার্কিংসহ পূর্ণ বিষয়ভিত্তিক পরীক্ষা",
  ],
  [
    "Detailed explanation, why other options are wrong, easy memory tricks",
    "বিস্তারিত ব্যাখ্যা, অন্য অপশন কেন ভুল ও মনে রাখার সহজ কৌশল",
  ],
  ["Download notes and practice as PDF", "নোট ও প্র্যাকটিস PDF আকারে ডাউনলোড"],
];

/** A TrxID a visitor entered before logging in, sent as soon as they are back. */
const PENDING_KEY = "bd3schools:pro-pending-trx";

const STATUS = {
  pending: [
    "Checking",
    "যাচাই চলছে",
    faHourglassHalf,
    "bg-amber-500/12 text-amber-700 dark:text-amber-300",
  ],
  approved: [
    "Approved",
    "সফল",
    faCircleCheck,
    "bg-emerald-500/12 text-emerald-700 dark:text-emerald-300",
  ],
  rejected: [
    "Not approved",
    "বাতিল",
    faXmark,
    "bg-rose-500/12 text-rose-700 dark:text-rose-300",
  ],
};

/** Pro by bKash Send Money: what Pro gives, how to pay, the TrxID form and the student's payments. */
export default function ProPlan() {
  const { L, num, fmtDate, isGuest, isPro, requireAccount, set } = useApp();
  const [info, setInfo] = useState(null);
  const [trxId, setTrxId] = useState("");
  const [sender, setSender] = useState("");
  const [sending, setSending] = useState(false);
  /** The form is shown again on purpose ("submit again"), even while a payment is being checked. */
  const [formOpen, setFormOpen] = useState(false);

  useSeo({
    title: L(
      "bd3schools Pro — 52nd Special BCS Target",
      "bd3schools Pro — ৫২তম বিশেষ বিসিএস টার্গেট",
    ),
  });

  const load = useCallback(
    () =>
      proApi
        .show()
        .then((data) => {
          setInfo(data);
          if (data.is_pro && !isPro)
            authApi.me().then(({ data: user }) => set({ user }));
        })
        .catch(() => {}),
    [isPro, set],
  );

  useEffect(() => {
    if (!isGuest) load();
    else
      proApi
        .plan()
        .then(setInfo)
        .catch(() => {});
  }, [isGuest, load]);

  useEffect(() => trackPro("pro_page_view", {}, { once: true }), []);

  // While a payment is being checked, look again every 10 seconds so Pro shows the moment the SMS arrives.
  const waiting = info?.payments?.some((p) => p.status === "pending");
  useEffect(() => {
    if (!waiting) return undefined;
    const timer = setInterval(load, 10000);
    return () => clearInterval(timer);
  }, [waiting, load]);

  const latest = info?.payments?.[0];
  const justApproved =
    latest?.status === "approved" &&
    latest.approved_at &&
    Date.now() - new Date(latest.approved_at).getTime() < 86400000;
  const showStatus =
    !formOpen && latest && (latest.status === "pending" || justApproved);
  const price = info?.price ?? PRO_DEFAULT.price;
  const until = info ? info.until : PRO_DEFAULT.until;
  const [periodEn, periodBn] = proPeriod({ until, days: info?.days }, num);
  // Pro already runs to the end date: nothing more to pay.
  const coveredToEnd =
    isPro &&
    until &&
    info?.pro_until &&
    new Date(info.pro_until) >= new Date(until);

  const send = async (trx, from) => {
    setSending(true);
    try {
      const res = await proApi.claim({
        trx_id: trx.trim(),
        sender: from.trim() || undefined,
      });
      trackPro("pro_submit", {
        trx: trx.trim().toUpperCase(),
        result: res.is_pro ? "pro_on" : res.already ? "already" : res.status,
      });
      setTrxId("");
      setFormOpen(false);
      if (res.already)
        toast.info(
          L(
            "You already sent this TrxID. We are checking it.",
            "আপনি এই TrxID আগেই জমা দিয়েছেন। যাচাই চলছে।",
          ),
        );
      else if (res.is_pro)
        toast.success(L("Pro is on. Enjoy!", "Pro চালু হয়েছে। শুভকামনা!"));
      load();
    } catch (err) {
      trackPro("pro_submit_error", {
        trx: trx.trim().toUpperCase(),
        reason: String(err.message || "").slice(0, 100),
      });
      toast.error(
        err.message ||
          L("Could not send. Try again.", "জমা দেওয়া যায়নি। আবার চেষ্টা করুন।"),
      );
    } finally {
      setSending(false);
    }
  };

  // A visitor sees everything and pays first; the account is asked for only when the TrxID is sent.
  const submit = (e) => {
    e.preventDefault();
    if (isGuest) {
      try {
        sessionStorage.setItem(
          PENDING_KEY,
          JSON.stringify({ trx: trxId, sender }),
        );
      } catch {
        /* storage unavailable: the form keeps its values while the page stays open */
      }
      trackPro("pro_login_needed", { trx: trxId.trim().toUpperCase() });
      requireAccount("get Pro");
      return;
    }
    send(trxId, sender);
  };

  // Back from logging in: send the TrxID the visitor already entered.
  useEffect(() => {
    if (isGuest) return;
    let pending = null;
    try {
      pending = JSON.parse(sessionStorage.getItem(PENDING_KEY) || "null");
      sessionStorage.removeItem(PENDING_KEY);
    } catch {
      pending = null;
    }
    if (!pending?.trx) return;
    trackPro("pro_login_done", { trx: pending.trx.trim().toUpperCase() });
    send(pending.trx, pending.sender || "");
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isGuest]);

  const pasteTrxId = async () => {
    try {
      const text = await navigator.clipboard.readText();
      const found = trxIdFrom(text);
      trackPro("pro_paste", { found: found ? "yes" : "no" });
      if (found) setTrxId(found);
      else
        toast.error(
          L(
            "Copy the TrxID from the bKash message first.",
            "আগে bKash-এর মেসেজ থেকে TrxID কপি করুন।",
          ),
        );
    } catch {
      toast.info(
        L(
          "Long-press the box and choose Paste.",
          "বক্সে চেপে ধরে Paste বেছে নিন।",
        ),
      );
    }
  };

  const copyNumber = () => {
    navigator.clipboard?.writeText(info.number);
    trackPro("pro_copy_number");
    toast.success(L("Number copied", "নম্বর কপি হয়েছে"));
  };

  const sideVideo = info?.video && !coveredToEnd && !showStatus;

  return (
    <div
      className={cn(
        "mx-auto max-w-3xl pb-12",
        sideVideo &&
          "xl:grid xl:max-w-[67rem] xl:grid-cols-[minmax(0,48rem)_16rem] xl:items-start xl:gap-6",
      )}
    >
      <div className="min-w-0 space-y-4 md:space-y-5">
        <PageHeader
          back="/app/bcs-target"
          title={L("bd3schools Pro", "bd3schools Pro")}
          subtitle={L(
            "52nd Special BCS Target, full premium",
            "৫২তম বিশেষ বিসিএস টার্গেট, পূর্ণ প্রিমিয়াম",
          )}
          className="mb-4 md:mb-5"
        />

        <div className="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#e2136e] via-[#d4115f] to-[#9e0c4a] p-5 text-white shadow-[0_22px_45px_-22px_rgb(226_19_110/0.75)] md:p-7">
          <span
            aria-hidden
            className="pointer-events-none absolute -top-20 -right-16 -z-10 size-64 rounded-full bg-white/15 blur-3xl"
          />
          <svg
            aria-hidden
            viewBox="0 0 400 60"
            preserveAspectRatio="none"
            className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-14 w-full text-white/10"
          >
            <path
              fill="currentColor"
              d="M0 40 C 80 10, 160 60, 240 30 S 360 20, 400 35 L400 60 L0 60 Z"
            />
          </svg>
          <div className="flex items-start gap-4">
            <span className="grid size-14 shrink-0 place-items-center rounded-full bg-white text-2xl text-[#e2136e] shadow-lg">
              <FontAwesomeIcon icon={faCrown} />
            </span>
            <div className="min-w-0">
              <p className="text-sm font-semibold text-white/85">
                {L("Premium preparation", "প্রিমিয়াম প্রস্তুতি")}
              </p>
              <p className="mt-0.5 text-3xl font-extrabold md:text-4xl">
                ৳{num(price)}{" "}
                <span className="block text-base font-semibold text-white/85 sm:inline">
                  {L(periodEn, periodBn)}
                </span>
              </p>
              {isPro && info?.pro_until && (
                <p className="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-sm font-bold">
                  <FontAwesomeIcon icon={faCircleCheck} />{" "}
                  {L(
                    `Pro is on until ${fmtDate(info.pro_until, { day: "numeric", month: "long", year: "numeric" })}`,
                    `Pro সক্রিয়: ${fmtDate(info.pro_until, { day: "numeric", month: "long", year: "numeric" })} পর্যন্ত`,
                  )}
                </p>
              )}
            </div>
          </div>
          <ul className="mt-5 grid gap-2 sm:grid-cols-2">
            {FEATURES.map(([en, bn]) => (
              <li
                key={en}
                className="bn flex items-start gap-2 text-sm leading-snug"
              >
                <FontAwesomeIcon icon={faCheck} className="mt-1 text-xs" />{" "}
                {L(en, bn)}
              </li>
            ))}
          </ul>
        </div>

        {showStatus ? (
          <PaymentStatus
            payment={latest}
            onAgain={() => setFormOpen(true)}
            canAddMore={!until}
          />
        ) : coveredToEnd ? (
          <div className="card p-6 text-center">
            <span className="mx-auto grid size-14 place-items-center rounded-full bg-emerald-600 text-2xl text-white shadow-lg">
              <FontAwesomeIcon icon={faCircleCheck} />
            </span>
            <p className="bn mt-3 text-lg font-bold">
              {L(
                "Your Pro runs until the 52nd BCS ends",
                "আপনার Pro ৫২তম বিসিএস শেষ পর্যন্ত চালু",
              )}
            </p>
            <p className="bn mt-1 text-sm text-muted-foreground">
              {L(
                "Nothing more to pay. Keep preparing.",
                "আর কোনো পেমেন্ট লাগবে না। প্রস্তুতি চালিয়ে যান।",
              )}
            </p>
            <Link
              to="/app/bcs-target"
              className="mt-4 inline-flex h-12 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-6 font-bold text-white hover:bg-emerald-700"
            >
              <FontAwesomeIcon icon={faCrown} />{" "}
              {L("Open the 52nd BCS Target", "৫২তম বিসিএস টার্গেট খুলুন")}
            </Link>
          </div>
        ) : info && !info.number ? (
          <div className="card p-6 text-center text-sm text-muted-foreground">
            {L(
              "bKash payment is starting soon.",
              "bKash পেমেন্ট শিগগিরই চালু হচ্ছে।",
            )}
          </div>
        ) : (
          <div className="card space-y-5 overflow-hidden p-0">
            <div className="bg-[#e2136e]/8 px-4 pt-4 pb-3 md:px-6">
              <h2 className="text-lg font-bold text-[#c2105e] dark:text-pink-300">
                {isPro && !until
                  ? L("Add another month", "আরও এক মাস যোগ করুন")
                  : L("Pay with bKash in 3 steps", "৩ ধাপে bKash-এ পেমেন্ট করুন")}
              </h2>
              <div className="mt-3 grid grid-cols-3 gap-2 text-center">
                {[
                  [faPaperPlane, L("Send Money", "সেন্ড মানি")],
                  [faBangladeshiTakaSign, L(`৳${price}`, `৳${num(price)}`)],
                  [faReceipt, L("Type TrxID", "TrxID লিখুন")],
                ].map(([icon, label], i) => (
                  <div key={i} className="flex flex-col items-center gap-1.5">
                    <span className="grid size-12 place-items-center rounded-full bg-white text-lg text-[#e2136e] shadow-[0_6px_16px_-8px_rgb(226_19_110/0.6)] ring-1 ring-[#e2136e]/15 dark:bg-card">
                      <FontAwesomeIcon icon={icon} />
                    </span>
                    <span className="bn text-xs font-semibold">{label}</span>
                  </div>
                ))}
              </div>
              {info?.video && (
                <div className="xl:hidden">
                  <PaymentVideo url={info.video} />
                </div>
              )}
            </div>
            {latest?.status === "rejected" && !formOpen && (
              <p className="bn mx-4 rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800 md:mx-6 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                {L(
                  `We could not verify TrxID ${latest.trx_id}. Please check it in your bKash app and send it again.`,
                  `TrxID ${latest.trx_id} যাচাই করা যায়নি। bKash অ্যাপে মিলিয়ে দেখে আবার জমা দিন।`,
                )}
              </p>
            )}
            <ol className="space-y-5 px-4 md:px-6">
              <Step
                n={1}
                title={L(
                  "Open bKash and choose Send Money to this number",
                  "bKash অ্যাপে Send Money-তে এই নম্বর দিন",
                )}
              >
                {info?.number && (
                  <button
                    type="button"
                    onClick={copyNumber}
                    className="mt-2 flex w-full items-center justify-between gap-2 rounded-2xl border-2 border-dashed border-[#e2136e]/50 bg-[#e2136e]/6 px-4 py-3 text-left active:scale-[0.99] sm:w-auto sm:justify-start"
                  >
                    <span className="flex items-center gap-2 font-mono text-xl font-bold tracking-wider text-[#c2105e] dark:text-pink-300">
                      <FontAwesomeIcon
                        icon={faMobileScreen}
                        className="text-base"
                      />{" "}
                      {info.number}
                    </span>
                    <span className="inline-flex items-center gap-1 rounded-full bg-[#e2136e] px-3 py-1 text-xs font-bold text-white">
                      <FontAwesomeIcon icon={faCopy} /> {L("Copy", "কপি")}
                    </span>
                  </button>
                )}
                <BkashQr />
              </Step>
              <Step n={2} title={L(`Send ৳${price}`, `৳${num(price)} পাঠান`)}>
                <p className="text-sm text-muted-foreground">
                  {L(
                    "bKash may add its own small Send Money charge.",
                    "bKash-এর Send Money চার্জ (যদি থাকে) আলাদা।",
                  )}
                </p>
              </Step>
              <Step
                n={3}
                title={L(
                  "Type the TrxID from the bKash message",
                  "bKash-এর মেসেজে পাওয়া TrxID লিখুন",
                )}
              >
                <form onSubmit={submit} className="mt-2 grid gap-2.5">
                  <div className="relative">
                    <input
                      required
                      minLength={8}
                      maxLength={20}
                      autoComplete="off"
                      autoCapitalize="characters"
                      value={trxId}
                      onChange={(e) => setTrxId(e.target.value.toUpperCase())}
                      onPaste={(e) => {
                        e.preventDefault();
                        setTrxId(trxIdFrom(e.clipboardData.getData("text")));
                      }}
                      placeholder={L(
                        "TrxID, e.g. CLK7X2ABCD",
                        "TrxID, যেমন CLK7X2ABCD",
                      )}
                      className="h-13 w-full rounded-2xl border-2 bg-background pr-28 pl-4 font-mono text-base tracking-wider uppercase outline-none focus:border-[#e2136e] focus:ring-[3px] focus:ring-[#e2136e]/20"
                    />
                    <button
                      type="button"
                      onClick={pasteTrxId}
                      className="absolute top-1/2 right-2 inline-flex h-9 -translate-y-1/2 items-center gap-1.5 rounded-xl bg-[#e2136e] px-3.5 text-sm font-bold text-white active:scale-95"
                    >
                      <FontAwesomeIcon icon={faPaste} /> {L("Paste", "পেস্ট")}
                    </button>
                  </div>
                  <input
                    inputMode="tel"
                    maxLength={20}
                    value={sender}
                    onChange={(e) => setSender(e.target.value)}
                    placeholder={L(
                      "Your bKash number (optional)",
                      "যে নম্বর থেকে পাঠিয়েছেন (ঐচ্ছিক)",
                    )}
                    className="h-13 rounded-2xl border-2 bg-background px-4 text-base outline-none focus:border-[#e2136e] focus:ring-[3px] focus:ring-[#e2136e]/20"
                  />
                  <Button
                    type="submit"
                    disabled={sending}
                    className="h-13 rounded-2xl bg-[#e2136e] text-base font-bold text-white shadow-[0_12px_24px_-12px_rgb(226_19_110/0.8)] hover:bg-[#c8105f]"
                  >
                    <FontAwesomeIcon icon={faCrown} />{" "}
                    {sending
                      ? L("Sending…", "জমা হচ্ছে…")
                      : L("Get Pro", "Pro চালু করুন")}
                  </Button>
                  {isGuest && (
                    <p className="flex items-center justify-center gap-1.5 text-center text-xs text-muted-foreground">
                      <FontAwesomeIcon icon={faRightToBracket} />
                      {L(
                        "Next, log in with Google in one tap, so Pro is added to your account.",
                        "এরপর Google দিয়ে এক ক্লিকে লগইন করবেন, যাতে Pro আপনার অ্যাকাউন্টে যুক্ত হয়।",
                      )}
                    </p>
                  )}
                </form>
              </Step>
            </ol>
            <p className="mx-4 mb-4 flex items-start gap-2 rounded-2xl bg-muted/60 px-3.5 py-3 text-xs leading-relaxed text-muted-foreground md:mx-6 md:mb-6">
              <FontAwesomeIcon icon={faClock} className="mt-0.5" />
              {L(
                "Pro usually turns on within 5 minutes. If it takes longer, we check by hand and turn it on within a few hours. Each TrxID works once.",
                "সাধারণত ৫ মিনিটের মধ্যে Pro চালু হয়। দেরি হলে আমরা নিজে যাচাই করে কয়েক ঘণ্টার মধ্যে চালু করে দিই। একটি TrxID একবারই ব্যবহার করা যায়।",
              )}
            </p>
            {info?.whatsapp && (
              <a
                href={`https://wa.me/${String(info.whatsapp).replace(/\D/g, "")}?text=${encodeURIComponent("bd3schools Pro নিয়ে প্রশ্ন")}`}
                target="_blank"
                rel="noreferrer"
                onClick={() => trackPro("pro_whatsapp_click")}
                className="mx-4 mb-4 flex items-center justify-center gap-2 rounded-2xl border-2 border-[#25d366] px-4 py-3 text-sm font-bold text-[#128c4a] md:mx-6 md:mb-6 dark:text-[#5fe08f]"
              >
                <FontAwesomeIcon icon={faWhatsapp} />{" "}
                {L("Questions? Ask us on WhatsApp", "প্রশ্ন আছে? WhatsApp করুন")}
              </a>
            )}
          </div>
        )}

        <ProReviews />

        {info?.payments?.length > 0 && (
          <div className="card p-4 md:p-6">
            <h2 className="mb-3 font-bold">
              {L("Your payments", "আপনার পেমেন্ট")}
            </h2>
            <ul className="divide-y">
              {info.payments.map((p) => {
                const [en, bn, icon, tone] = STATUS[p.status] ?? STATUS.pending;
                return (
                  <li
                    key={p.id}
                    className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm first:pt-0 last:pb-0"
                  >
                    <span className="font-mono font-semibold">{p.trx_id}</span>
                    <span className="text-xs text-muted-foreground">
                      {fmtDate(p.created_at, {
                        day: "numeric",
                        month: "short",
                        hour: "numeric",
                        minute: "2-digit",
                      })}
                    </span>
                    <span
                      className={cn(
                        "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold",
                        tone,
                      )}
                    >
                      <FontAwesomeIcon icon={icon} /> {L(en, bn)}
                    </span>
                  </li>
                );
              })}
            </ul>
          </div>
        )}

        <p className="text-center text-xs text-muted-foreground">
          <Link
            to="/app/bcs-target"
            className="font-semibold text-primary hover:underline"
          >
            {L("Go to the 52nd BCS Target", "৫২তম বিসিএস টার্গেটে যান")}
          </Link>
        </p>
      </div>
      {sideVideo && (
        <aside className="hidden xl:sticky xl:top-24 xl:block">
          <PaymentVideo url={info.video} side />
        </aside>
      )}
    </div>
  );
}

/** After sending: "thank you, we are checking" (it looks again by itself), or "Pro is on". Can open the form again. */
function PaymentStatus({ payment, onAgain, canAddMore }) {
  const { L } = useApp();
  const approved = payment.status === "approved";
  return (
    <div className="card overflow-hidden p-0 text-center">
      <div
        className={cn(
          "px-5 pt-7 pb-5",
          approved ? "bg-emerald-500/10" : "bg-[#e2136e]/8",
        )}
      >
        <span
          className={cn(
            "mx-auto grid size-16 place-items-center rounded-full text-2xl text-white shadow-lg",
            approved ? "bg-emerald-600" : "bg-[#e2136e]",
          )}
        >
          <FontAwesomeIcon
            icon={approved ? faCircleCheck : faHourglassHalf}
            className={approved ? "" : "animate-pulse"}
          />
        </span>
        <h2 className="bn mt-4 text-xl font-extrabold">
          {approved
            ? L("Pro is on!", "Pro চালু হয়েছে!")
            : L(
                "Thank you! We got your payment details",
                "ধন্যবাদ! আপনার পেমেন্টের তথ্য পেয়েছি",
              )}
        </h2>
        <p className="bn mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted-foreground">
          {approved
            ? L(
                "All premium features of the 52nd BCS Target are open now. An invoice was sent to your email.",
                "৫২তম বিসিএস টার্গেটের সব প্রিমিয়াম সুবিধা এখন খোলা। ইনভয়েস আপনার ইমেইলে পাঠানো হয়েছে।",
              )
            : L(
                "We are verifying your payment. It usually takes a few minutes, at most a few hours. You can leave this page; Pro turns on by itself.",
                "আপনার পেমেন্ট যাচাই করা হচ্ছে। সাধারণত কয়েক মিনিট লাগে, সর্বোচ্চ কয়েক ঘণ্টা। এই পেজ ছেড়ে গেলেও সমস্যা নেই, যাচাই হলে Pro নিজে থেকেই চালু হবে।",
              )}
        </p>
        <p className="mt-3 inline-flex items-center gap-2 rounded-full border bg-background px-3.5 py-1.5 text-xs">
          <span className="text-muted-foreground">TrxID</span>{" "}
          <span className="font-mono font-bold">{payment.trx_id}</span>
        </p>
        {!approved && (
          <p className="bn mt-3 flex items-center justify-center gap-2 text-xs font-semibold text-[#c2105e] dark:text-pink-300">
            <span className="size-2 animate-ping rounded-full bg-[#e2136e]" />{" "}
            {L("Checking…", "যাচাই চলছে…")}
          </p>
        )}
      </div>
      <div className="flex flex-col gap-2 p-4 sm:flex-row sm:justify-center">
        {approved ? (
          <Link
            to="/app/bcs-target"
            className="inline-flex h-12 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-6 font-bold text-white hover:bg-emerald-700"
          >
            <FontAwesomeIcon icon={faCrown} />{" "}
            {L("Open the 52nd BCS Target", "৫২তম বিসিএস টার্গেট খুলুন")}
          </Link>
        ) : (
          <button
            type="button"
            onClick={onAgain}
            className="bn h-12 rounded-2xl border-2 px-5 text-sm font-semibold hover:bg-muted"
          >
            {L(
              "Typed a wrong TrxID? Send again",
              "ভুল TrxID দিয়েছেন? আবার জমা দিন",
            )}
          </button>
        )}
        {approved && canAddMore && (
          <button
            type="button"
            onClick={onAgain}
            className="bn h-12 rounded-2xl border-2 px-5 text-sm font-semibold hover:bg-muted"
          >
            {L("Add another month", "আরও এক মাস যোগ করুন")}
          </button>
        )}
      </div>
    </div>
  );
}

/** The TrxID from what was pasted: the whole bKash message ("... TrxID CLK7X2ABCD at ...") or just the ID. */
/** A short recording of paying for Pro: a YouTube link plays in the YouTube player, anything else as a video file. */
function PaymentVideo({ url, side = false }) {
  const { L } = useApp();
  const youtube =
    /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([\w-]{11})/.exec(
      url,
    )?.[1];
  const title = L("How to pay for Pro (video)", "কীভাবে পেমেন্ট করবেন (ভিডিও)");

  const onPlay = () => trackPro("pro_video_play", {}, { once: true });
  const poster =
    url === "/videos/pro-payment.mp4" ? "/videos/pro-payment.jpg" : undefined;

  if (!youtube) {
    const player = (
      <video
        src={url}
        poster={poster}
        controls
        playsInline
        preload="none"
        onPlay={onPlay}
        aria-label={title}
        className={cn(
          "aspect-[9/16] shrink-0 rounded-xl bg-black object-cover",
          side ? "w-full" : "w-24",
        )}
      />
    );
    return side ? (
      <div className="card space-y-3 p-3">
        <p className="bn text-sm font-bold text-[#c2105e] dark:text-pink-300">
          {title}
        </p>
        {player}
      </div>
    ) : (
      <div className="mt-4 flex items-center gap-3 rounded-2xl bg-white p-2 ring-1 ring-[#e2136e]/15 dark:bg-card">
        {player}
        <div className="bn min-w-0 text-sm">
          <p className="font-bold text-[#c2105e] dark:text-pink-300">{title}</p>
          <p className="mt-1 text-xs text-muted-foreground">
            {L(
              "A 10-second video. Tap play; use the corner button for full screen.",
              "১০ সেকেন্ডের ভিডিও। প্লে চাপুন; বড় করে দেখতে কোণার বাটন চাপুন।",
            )}
          </p>
        </div>
      </div>
    );
  }

  return (
    <div
      className="mt-4 overflow-hidden rounded-2xl bg-black shadow-sm ring-1 ring-[#e2136e]/15"
      onPlay={onPlay}
    >
      {youtube ? (
        <iframe
          src={`https://www.youtube-nocookie.com/embed/${youtube}`}
          title={title}
          loading="lazy"
          allow="encrypted-media; picture-in-picture"
          allowFullScreen
          className="aspect-video w-full"
        />
      ) : null}
    </div>
  );
}

function trxIdFrom(text) {
  const value = String(text ?? "");
  const inMessage = value.match(/TrxID\s*:?\s*([A-Za-z0-9]{8,14})/i);
  return (inMessage ? inMessage[1] : value.replace(/[^A-Za-z0-9]/g, ""))
    .toUpperCase()
    .slice(0, 20);
}

/** The admin's own bKash "My QR" (public/bkash-qr-99.png): scanning it in the bKash app opens Send Money to that number. Hidden until the file is there. */
function BkashQr() {
  const { L } = useApp();
  const [shown, setShown] = useState(true);
  if (!shown) return null;
  return (
    <div className="mt-3 flex flex-col items-center gap-3 rounded-2xl border bg-background p-3 sm:flex-row sm:items-center">
      <img
        src="/bkash-qr-99.png"
        alt={L("bKash QR code", "bKash QR কোড")}
        width="190"
        height="233"
        onError={() => setShown(false)}
        className="w-48 shrink-0 rounded-xl bg-white object-contain"
      />
      <div className="bn space-y-2 text-center text-sm text-muted-foreground sm:text-left">
        <p>
          {L(
            "Or scan this QR in the bKash app. On a phone, save it and choose it from the gallery in bKash's scanner.",
            "অথবা bKash অ্যাপে এই QR স্ক্যান করুন। মোবাইলে থাকলে QR সেভ করে bKash-এর স্ক্যানারে গ্যালারি থেকে বেছে নিন।",
          )}
        </p>
        <a
          href="/bkash-qr-99.png"
          download="bd3schools-bkash-qr.png"
          onClick={() => trackPro("pro_qr_download")}
          className="inline-flex h-10 items-center gap-2 rounded-full border-2 border-[#e2136e]/40 px-4 font-semibold text-[#c2105e] hover:bg-[#e2136e]/8 dark:text-pink-300"
        >
          <FontAwesomeIcon icon={faDownload} /> {L("Save QR", "QR ডাউনলোড")}
        </a>
      </div>
    </div>
  );
}

function Step({ n, title, children }) {
  const { num } = useApp();
  return (
    <li className="flex gap-3">
      <span className="grid size-8 shrink-0 place-items-center rounded-full bg-[#e2136e] text-sm font-bold text-white">
        {num(n)}
      </span>
      <div className="min-w-0 flex-1 pt-1">
        <p className="bn font-semibold">{title}</p>
        {children}
      </div>
    </li>
  );
}
