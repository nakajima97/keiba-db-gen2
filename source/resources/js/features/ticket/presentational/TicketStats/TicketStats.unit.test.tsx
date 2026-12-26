import { render, screen, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";
import TicketStats from "./index";
import type { TicketStatsProps } from "./types";

const dummyProps: TicketStatsProps = {
	period: "all",
	years: ["2026", "2025"],
	onPeriodChange: () => {},
	summary: {
		count: 4,
		purchase_amount: 5000,
		payout_amount: 6000,
		return_rate: 120,
		hit_rate: 25,
	},
	ticketTypes: [
		{
			name: "umaren",
			label: "馬連",
			count: 3,
			purchase_amount: 4000,
			payout_amount: 6000,
			return_rate: 150,
			hit_rate: 33.3,
			buy_types: [
				{
					name: "nagashi",
					label: "流し",
					count: 2,
					purchase_amount: 3000,
					payout_amount: 1500,
					return_rate: 50,
					hit_rate: 50,
				},
			],
		},
	],
};

const cellTexts = (rowName: RegExp): (string | null)[] =>
	within(screen.getByRole("row", { name: rowName }))
		.getAllByRole("cell")
		.map((cell) => cell.textContent);

describe("TicketStats", () => {
	it("期間の選択肢に年が新しい順で表示され、選択するとその年が通知される", async () => {
		// Arrange
		const user = userEvent.setup();
		const onPeriodChange = vi.fn();
		render(<TicketStats {...dummyProps} onPeriodChange={onPeriodChange} />);

		// Act
		await user.click(screen.getByRole("combobox"));
		const labels = screen
			.getAllByRole("option")
			.map((option) => option.textContent);
		await user.click(screen.getByRole("option", { name: "2025年" }));

		// Assert
		expect(labels).toEqual([
			"直近1ヶ月",
			"直近3ヶ月",
			"直近6ヶ月",
			"直近1年",
			"2026年",
			"2025年",
			"全期間",
		]);
		expect(onPeriodChange).toHaveBeenCalledWith("2025");
	});

	it("券種の小計と買い方ごとの内訳が表示される", () => {
		// Act
		render(<TicketStats {...dummyProps} />);

		// Assert
		expect(cellTexts(/^馬連/)).toEqual([
			"3",
			"¥4,000",
			"¥6,000",
			"150.0%",
			"33.3%",
		]);
		expect(cellTexts(/^流し/)).toEqual([
			"2",
			"¥3,000",
			"¥1,500",
			"50.0%",
			"50.0%",
		]);
	});

	it("全体の合計が表示される", () => {
		// Act
		render(<TicketStats {...dummyProps} />);

		// Assert
		expect(screen.getByText("4件")).toBeInTheDocument();
		expect(screen.getByText("¥5,000")).toBeInTheDocument();
		expect(screen.getByText("120.0%")).toBeInTheDocument();
		expect(screen.getByText("25.0%")).toBeInTheDocument();
	});

	it("回収率は100%以上が緑色、100%未満が赤色で表示される", () => {
		// Act
		render(<TicketStats {...dummyProps} />);

		// Assert
		expect(screen.getByText("150.0%")).toHaveClass("text-green-600");
		expect(
			within(screen.getByRole("row", { name: /^流し/ })).getAllByText(
				"50.0%",
			)[0],
		).toHaveClass("text-red-600");
	});

	it("対象の馬券がない場合は空メッセージが表示され、表は表示されない", () => {
		// Act
		render(<TicketStats {...dummyProps} summary={null} ticketTypes={[]} />);

		// Assert
		expect(
			screen.getByText("該当する馬券の記録がありません"),
		).toBeInTheDocument();
		expect(screen.queryByRole("table")).not.toBeInTheDocument();
	});
});
