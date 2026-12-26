import { Head, router, usePage } from "@inertiajs/react";
import TicketStats from "@/features/ticket/presentational/TicketStats";
import type {
	TicketStatsPeriod,
	TicketStatsProps,
} from "@/features/ticket/presentational/TicketStats";
import { stats } from "@/routes/tickets";

type TicketStatsPageProps = Omit<TicketStatsProps, "onPeriodChange">;

const TicketsStats = () => {
	const { period, years, summary, ticketTypes } =
		usePage<TicketStatsPageProps>().props;

	const handlePeriodChange = (next: TicketStatsPeriod) => {
		router.get(
			stats.url(),
			{ period: next },
			{ preserveState: false, preserveScroll: true },
		);
	};

	return (
		<>
			<Head title="馬券種別成績" />
			<TicketStats
				period={period}
				years={years}
				onPeriodChange={handlePeriodChange}
				summary={summary}
				ticketTypes={ticketTypes}
			/>
		</>
	);
};

export default TicketsStats;

TicketsStats.layout = {
	breadcrumbs: [
		{
			title: "Ticket Stats",
			href: stats(),
		},
	],
};
