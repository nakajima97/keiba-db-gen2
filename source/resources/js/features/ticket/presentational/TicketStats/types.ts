/**
 * 期間フィルタの値。プリセット値または西暦の年（レース開催日で絞り込む）。デフォルトは `all`。
 */
export type TicketStatsPeriod = "1m" | "3m" | "6m" | "1y" | "all" | `${number}`;

/**
 * 馬券のまとまり1つ分の集計値。
 */
export type TicketStatsValues = {
	/** 購入件数 */
	count: number;
	/** 購入額（円） */
	purchase_amount: number;
	/** 払戻額（円） */
	payout_amount: number;
	/** 回収率（%）= payout_amount / purchase_amount * 100 */
	return_rate: number;
	/** 的中率（%）= 的中件数 / count * 100 */
	hit_rate: number;
};

export type TicketStatsBuyType = TicketStatsValues & {
	name: string;
	label: string;
};

export type TicketStatsTicketType = TicketStatsValues & {
	name: string;
	label: string;
	/** 買い方ごとの内訳 */
	buy_types: TicketStatsBuyType[];
};

export type TicketStatsProps = {
	period: TicketStatsPeriod;
	/** 期間フィルタで選択できる年（新しい順） */
	years: `${number}`[];
	onPeriodChange: (period: TicketStatsPeriod) => void;
	/** 全体の合計。対象の馬券がない場合は null */
	summary: TicketStatsValues | null;
	ticketTypes: TicketStatsTicketType[];
};
