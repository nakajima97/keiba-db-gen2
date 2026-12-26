import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";
import { createInertiaReactMock } from "@/tests/mocks";
import TicketsStats from "./stats";

const { routerGet } = vi.hoisted(() => ({ routerGet: vi.fn() }));

vi.mock("@inertiajs/react", () =>
	createInertiaReactMock({
		usePage: () => ({
			props: { period: "all", years: [], summary: null, ticketTypes: [] },
		}),
		router: { get: routerGet },
	}),
);

vi.mock("@/routes/tickets", () => ({
	stats: Object.assign(() => "/tickets/stats", {
		url: () => "/tickets/stats",
	}),
}));

vi.mock("@/components/shadcn/ui/select", () => ({
	Select: ({ onValueChange }: { onValueChange: (v: string) => void }) => (
		<button type="button" onClick={() => onValueChange("3m")}>
			期間選択
		</button>
	),
	SelectTrigger: () => null,
	SelectValue: () => null,
	SelectContent: () => null,
	SelectItem: () => null,
}));

describe("馬券種別成績ページ", () => {
	it("期間を変更すると選択した期間のクエリパラメータで再取得する", async () => {
		// Arrange
		const user = userEvent.setup();
		render(<TicketsStats />);

		// Act
		await user.click(screen.getByRole("button", { name: "期間選択" }));

		// Assert
		expect(document.title).toBe("馬券種別成績");
		expect(routerGet).toHaveBeenCalledWith(
			"/tickets/stats",
			{ period: "3m" },
			expect.anything(),
		);
	});
});
