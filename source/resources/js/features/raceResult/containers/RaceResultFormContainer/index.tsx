import { useForm } from "@inertiajs/react";
import RaceResultForm from "@/features/raceResult/presentational/RaceResultForm";

type RaceResultFormContainerProps = {
	raceUid: string;
	venueName: string;
	raceDate: string;
	raceNumber: number;
	/** 「結果未入力のみ」の一覧から遷移してきたか。保存後にその一覧へ戻すため送信先に引き継ぐ */
	fromMissingResults?: boolean;
	disabled?: boolean;
};

const RaceResultFormContainer = ({
	raceUid,
	venueName,
	raceDate,
	raceNumber,
	fromMissingResults = false,
	disabled,
}: RaceResultFormContainerProps) => {
	const form = useForm({ result_text: "", text: "" });

	const handleSubmit = () => {
		form.clearErrors();
		const query = fromMissingResults ? "?from=missing-results" : "";
		form.post(`/races/${raceUid}/result${query}`, {
			onError: (errors) => {
				if (!errors.result_text && !errors.text) {
					form.setError("text", "保存に失敗しました。");
				}
			},
		});
	};

	return (
		<RaceResultForm
			venueName={venueName}
			raceDate={raceDate}
			raceNumber={raceNumber}
			resultPasteValue={form.data.result_text}
			onResultPasteChange={(value) => form.setData("result_text", value)}
			resultParseError={form.errors.result_text ?? null}
			payoutPasteValue={form.data.text}
			onPayoutPasteChange={(value) => form.setData("text", value)}
			payoutParseError={form.errors.text ?? null}
			onSubmit={handleSubmit}
			isSubmitting={form.processing}
			disabled={disabled}
		/>
	);
};

export default RaceResultFormContainer;
