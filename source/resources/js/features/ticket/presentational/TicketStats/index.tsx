import { Fragment } from "react";
import ScrollableTable from "@/components/presentational/ScrollableTable";
import {
	Card,
	CardContent,
	CardHeader,
	CardTitle,
} from "@/components/shadcn/ui/card";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/shadcn/ui/select";
import type {
	TicketStatsPeriod,
	TicketStatsProps,
	TicketStatsValues,
} from "./types";

const RECENT_PERIOD_OPTIONS: { value: TicketStatsPeriod; label: string }[] = [
	{ value: "1m", label: "直近1ヶ月" },
	{ value: "3m", label: "直近3ヶ月" },
	{ value: "6m", label: "直近6ヶ月" },
	{ value: "1y", label: "直近1年" },
];

const VALUE_HEADERS = ["件数", "購入額", "払戻額", "回収率", "的中率"];

const formatYen = (value: number): string => `¥${value.toLocaleString()}`;
const formatPercent = (value: number): string => `${value.toFixed(1)}%`;
const returnRateColor = (value: number): string =>
	value >= 100 ? "text-green-600" : "text-red-600";

const ValueCells = ({ values }: { values: TicketStatsValues }) => (
	<>
		<td className="px-4 py-3 text-right tabular-nums">
			{values.count.toLocaleString()}
		</td>
		<td className="px-4 py-3 text-right tabular-nums">
			{formatYen(values.purchase_amount)}
		</td>
		<td className="px-4 py-3 text-right tabular-nums">
			{formatYen(values.payout_amount)}
		</td>
		<td
			className={`px-4 py-3 text-right tabular-nums ${returnRateColor(values.return_rate)}`}
		>
			{formatPercent(values.return_rate)}
		</td>
		<td className="px-4 py-3 text-right tabular-nums">
			{formatPercent(values.hit_rate)}
		</td>
	</>
);

const TicketStats = ({
	period,
	years,
	onPeriodChange,
	summary,
	ticketTypes,
}: TicketStatsProps) => {
	return (
		<div className="flex flex-col gap-6">
			<div className="flex flex-wrap items-center justify-between gap-4">
				<div className="flex flex-col gap-1">
					<h1 className="text-xl font-semibold">馬券種別成績</h1>
					<p className="text-sm text-muted-foreground">
						結果が入力済みの馬券を、券種・買い方ごとに集計します。単複は払戻金額の自動計算に未対応のため含みません。
					</p>
				</div>
				<Select
					value={period}
					onValueChange={(value) => onPeriodChange(value as TicketStatsPeriod)}
				>
					<SelectTrigger className="w-40" aria-label="期間">
						<SelectValue placeholder="期間を選択" />
					</SelectTrigger>
					<SelectContent>
						{RECENT_PERIOD_OPTIONS.map((option) => (
							<SelectItem key={option.value} value={option.value}>
								{option.label}
							</SelectItem>
						))}
						{years.map((year) => (
							<SelectItem key={year} value={year}>
								{year}年
							</SelectItem>
						))}
						<SelectItem value="all">全期間</SelectItem>
					</SelectContent>
				</Select>
			</div>

			{summary === null ? (
				<div className="flex items-center justify-center py-16 text-muted-foreground">
					<p>該当する馬券の記録がありません</p>
				</div>
			) : (
				<>
					<section className="flex flex-col gap-2">
						<h2 className="text-base font-semibold">合計</h2>
						<div className="grid grid-cols-2 gap-4 lg:grid-cols-5">
							{[
								{
									label: "件数",
									value: `${summary.count.toLocaleString()}件`,
								},
								{ label: "購入額", value: formatYen(summary.purchase_amount) },
								{ label: "払戻額", value: formatYen(summary.payout_amount) },
								{
									label: "回収率",
									value: formatPercent(summary.return_rate),
									color: returnRateColor(summary.return_rate),
								},
								{ label: "的中率", value: formatPercent(summary.hit_rate) },
							].map(({ label, value, color }) => (
								<Card key={label}>
									<CardHeader>
										<CardTitle className="text-sm text-muted-foreground">
											{label}
										</CardTitle>
									</CardHeader>
									<CardContent>
										<p className={`text-2xl font-bold ${color ?? ""}`}>
											{value}
										</p>
									</CardContent>
								</Card>
							))}
						</div>
					</section>

					<section className="flex flex-col gap-2">
						<h2 className="text-base font-semibold">券種・買い方別</h2>
						<ScrollableTable>
							<thead>
								<tr className="border-b bg-muted/50">
									<th className="px-4 py-3 text-left font-medium text-muted-foreground">
										券種・買い方
									</th>
									{VALUE_HEADERS.map((header) => (
										<th
											key={header}
											className="px-4 py-3 text-right font-medium text-muted-foreground"
										>
											{header}
										</th>
									))}
								</tr>
							</thead>
							<tbody>
								{ticketTypes.map((ticketType) => (
									<Fragment key={ticketType.name}>
										<tr className="border-b bg-muted/30 font-semibold">
											<th scope="row" className="px-4 py-3 text-left">
												{ticketType.label}
											</th>
											<ValueCells values={ticketType} />
										</tr>
										{ticketType.buy_types.map((buyType) => (
											<tr
												key={buyType.name}
												className="border-b last:border-0 hover:bg-muted/30"
											>
												<th
													scope="row"
													className="py-3 pr-4 pl-8 text-left font-normal text-muted-foreground"
												>
													{buyType.label}
												</th>
												<ValueCells values={buyType} />
											</tr>
										))}
									</Fragment>
								))}
							</tbody>
						</ScrollableTable>
					</section>
				</>
			)}
		</div>
	);
};

export default TicketStats;

export type {
	TicketStatsBuyType,
	TicketStatsPeriod,
	TicketStatsProps,
	TicketStatsTicketType,
	TicketStatsValues,
} from "./types";
