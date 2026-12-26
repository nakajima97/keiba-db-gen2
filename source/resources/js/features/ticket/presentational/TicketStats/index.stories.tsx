import type { Meta, StoryObj } from "@storybook/react-vite";
import TicketStats from ".";

const meta: Meta<typeof TicketStats> = {
	title: "features/ticket/presentational/TicketStats",
	component: TicketStats,
	args: { period: "all", years: ["2026", "2025"], onPeriodChange: () => {} },
};

export default meta;
type Story = StoryObj<typeof TicketStats>;

export const Default: Story = {
	args: {
		summary: {
			count: 42,
			purchase_amount: 84000,
			payout_amount: 72000,
			return_rate: 85.7,
			hit_rate: 21.4,
		},
		ticketTypes: [
			{
				name: "umaren",
				label: "馬連",
				count: 30,
				purchase_amount: 60000,
				payout_amount: 72000,
				return_rate: 120.0,
				hit_rate: 30.0,
				buy_types: [
					{
						name: "nagashi",
						label: "流し",
						count: 20,
						purchase_amount: 40000,
						payout_amount: 60000,
						return_rate: 150.0,
						hit_rate: 35.0,
					},
					{
						name: "box",
						label: "ボックス",
						count: 10,
						purchase_amount: 20000,
						payout_amount: 12000,
						return_rate: 60.0,
						hit_rate: 20.0,
					},
				],
			},
			{
				name: "sanrenpuku",
				label: "三連複",
				count: 12,
				purchase_amount: 24000,
				payout_amount: 0,
				return_rate: 0,
				hit_rate: 0,
				buy_types: [
					{
						name: "nagashi",
						label: "流し",
						count: 12,
						purchase_amount: 24000,
						payout_amount: 0,
						return_rate: 0,
						hit_rate: 0,
					},
				],
			},
		],
	},
};

export const Empty: Story = {
	args: { summary: null, ticketTypes: [] },
};
